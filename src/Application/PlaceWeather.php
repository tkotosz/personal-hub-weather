<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\KeptForecast;
use App\Domain\Place;

/** A place and its forecast, only what of it is not over yet. */
final readonly class PlaceWeather
{
    public function __construct(public Place $place, public KeptForecast $kept)
    {
    }
}
