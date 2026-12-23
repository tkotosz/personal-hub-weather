<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Coordinates;
use App\Domain\Forecast;
use App\Domain\FoundPlace;
use App\Domain\PlaceName;
use App\Domain\SourceUnavailable;
use App\Domain\TimeZone;
use App\Domain\WeatherSource;

/** A source that answers what a test says, and counts how often it was asked. */
final class InMemoryWeatherSource implements WeatherSource
{
    public ?Forecast $forecast = null;

    /** @var list<FoundPlace>|null null when it does not answer */
    public ?array $places = [];

    public int $asked = 0;

    public function forecast(Coordinates $at, TimeZone $timeZone): Forecast|SourceUnavailable
    {
        ++$this->asked;

        return $this->forecast ?? new SourceUnavailable('No answer');
    }

    public function placesNamed(PlaceName $name): array|SourceUnavailable
    {
        ++$this->asked;

        return $this->places === null ? new SourceUnavailable('No answer') : array_values(array_filter(
            $this->places,
            static fn (FoundPlace $place): bool => $place->name->equals($name),
        ));
    }
}
