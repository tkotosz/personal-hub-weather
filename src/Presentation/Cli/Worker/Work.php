<?php

declare(strict_types=1);

namespace App\Presentation\Cli\Worker;

use Generator;
use OpenTelemetry\Context\Context;
use Psr\Log\LoggerInterface;
use Throwable;
use Turnout\Console\Outcome;
use Turnout\Console\Tone;
use Turnout\Pipeline\Ask;
use Turnout\Pipeline\Effects;
use Turnout\Pipeline\Stop;

/**
 * The worker's rounds, until asked to stop: the forecasts fetched when it is time (`Schedule`). A round that
 * fails is logged and the next one tries again (a database busy or restarting). After each round it reports, so
 * a stop (Ctrl+C, SIGTERM from `docker stop`) ends it between rounds.
 */
final readonly class Work
{
    public function __construct(private Schedule $schedule, private LoggerInterface $logger)
    {
    }

    /** @return Generator<int, Round, mixed, Outcome> */
    #[Effects]
    public function __invoke(WorkerInput $input): Generator
    {
        $failed = new FailedRounds();
        for ($round = 1;; ++$round) {
            if ($this->round()) {
                $failed->none();
            } elseif ($failed->oneMore()) {
                $this->logger->error('Worker rounds failed in a row: stopping, to start again with new connections', [
                    'rounds' => $failed->inARow(),
                ]);

                return Outcome::failure(
                    "{$failed->inARow()} rounds failed in a row: stopping, so the container starts again with new"
                    . ' connections',
                );
            }
            if ($input->once || (yield from Ask::for(new Round($round))) instanceof Stop) {
                return Outcome::text()->with(Tone::Note, "Stopped after $round rounds");
            }
            sleep($input->pause);
        }
    }

    /**
     * A round on the root context: its spans start traces of their own, and its log lines name no trace. The
     * worker's run has a span too (the container's Observer), open as long as the worker runs: a round inside
     * it would make the worker's whole life one trace.
     *
     * @return bool whether it worked
     */
    private function round(): bool
    {
        $scope = Context::getRoot()->activate();
        try {
            $this->schedule->look();

            return true;
        } catch (Throwable $exception) {
            $this->logger->error(
                'A worker round failed: {message}',
                ['message' => $exception->getMessage(), 'exception' => $exception],
            );

            return false;
        } finally {
            $scope->detach();
        }
    }
}
