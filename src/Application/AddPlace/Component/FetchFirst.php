<?php

declare(strict_types=1);

namespace App\Application\AddPlace\Component;

use App\Application\FetchForecast;
use App\Application\PlaceWeather;
use App\Domain\Place;

/** The first forecast, so the place shows something at once; without one the place stays and the worker asks again. */
final readonly class FetchFirst
{
    public function __construct(private FetchForecast $fetch)
    {
    }

    public function __invoke(Place $place): PlaceWeather
    {
        return new PlaceWeather($place, $this->fetch->for($place));
    }
}
