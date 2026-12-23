<?php

declare(strict_types=1);

namespace App\Application\ShowWeather\Data;

/** Every place, or only the one of this id or name. */
final readonly class WeatherQuery
{
    public function __construct(public ?string $place = null)
    {
    }
}
