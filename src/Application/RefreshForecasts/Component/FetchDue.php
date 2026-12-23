<?php

declare(strict_types=1);

namespace App\Application\RefreshForecasts\Component;

use App\Application\FetchForecast;
use App\Application\RefreshForecasts\Data\RefreshDue;
use App\Application\RefreshForecasts\Data\Refreshed;
use App\Domain\Forecasts;
use App\Domain\Places;
use Psr\Clock\ClockInterface;

/** Place by place, each due one asked for. */
final readonly class FetchDue
{
    public function __construct(
        private Places $places,
        private Forecasts $forecasts,
        private FetchForecast $fetch,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(RefreshDue $command): Refreshed
    {
        $fetched = $failed = 0;
        foreach ($this->places->all() as $place) {
            if (!$this->forecasts->of($place->id)->isDueAt($this->clock->now())) {
                continue;
            }
            $this->fetch->for($place)->isFailing() ? ++$failed : ++$fetched;
        }

        return new Refreshed($fetched, $failed);
    }
}
