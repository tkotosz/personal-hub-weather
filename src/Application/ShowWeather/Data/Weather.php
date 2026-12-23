<?php

declare(strict_types=1);

namespace App\Application\ShowWeather\Data;

use App\Application\PlaceWeather;

/** The weather of the places asked for; empty when there is none. */
final readonly class Weather
{
    /** @param list<PlaceWeather> $places */
    public function __construct(public array $places)
    {
    }
}
