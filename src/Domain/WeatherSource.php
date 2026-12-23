<?php

declare(strict_types=1);

namespace App\Domain;

/** The outside service that knows the weather and the places. */
interface WeatherSource
{
    public function forecast(Coordinates $at, TimeZone $timeZone): Forecast|SourceUnavailable;

    /** @return list<FoundPlace>|SourceUnavailable the best match first */
    public function placesNamed(PlaceName $name): array|SourceUnavailable;
}
