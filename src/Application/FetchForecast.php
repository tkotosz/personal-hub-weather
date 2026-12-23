<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\Forecast;
use App\Domain\Forecasts;
use App\Domain\KeptForecast;
use App\Domain\Place;
use App\Domain\WeatherSource;
use Psr\Clock\ClockInterface;

/** A place's forecast asked for and kept; when none comes, the one from before stays. */
final readonly class FetchForecast
{
    public function __construct(
        private WeatherSource $source,
        private Forecasts $forecasts,
        private ClockInterface $clock,
    ) {
    }

    public function for(Place $place): KeptForecast
    {
        $given = $this->source->forecast($place->coordinates, $place->timeZone);
        $now = $this->clock->now();
        $kept = $given instanceof Forecast
            ? KeptForecast::fetched($given, $now)
            : $this->forecasts->of($place->id)->failed($now);
        $this->forecasts->keep($place->id, $kept);

        return $kept;
    }
}
