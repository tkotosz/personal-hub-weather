<?php

declare(strict_types=1);

namespace App\Presentation\Cli\Worker;

use App\Application\RefreshForecasts\Data\RefreshDue;
use App\Application\RefreshForecasts\RefreshForecasts;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

/**
 * The worker's schedule, looked at once a minute: the forecasts that are due asked for. A source that gives
 * nothing is no failure: it is logged as a warning and asked again. What is logged says how many, never which
 * place.
 */
final class Schedule
{
    private const int LOOK_EVERY_SECONDS = 60;

    private ?int $lastLook = null;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly ClockInterface $clock,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * After a look that broke the next one follows at once, so that a broken connection fails enough rounds in
     * a row for the worker to start again (`FailedRounds`).
     */
    public function look(): void
    {
        $now = $this->clock->now()->getTimestamp();
        if ($this->lastLook !== null && $now - $this->lastLook < self::LOOK_EVERY_SECONDS) {
            return;
        }
        $refreshed = $this->pipelines->run(RefreshForecasts::class, new RefreshDue());
        if ($refreshed instanceof BrokenPipe) {
            throw $refreshed->exception;
        }
        $this->lastLook = $now;
        if ($refreshed->fetched > 0) {
            $this->logger->info('Forecasts fetched', ['count' => $refreshed->fetched]);
        }
        if ($refreshed->failed > 0) {
            $this->logger->warning('Forecasts not given by the source', ['count' => $refreshed->failed]);
        }
    }
}
