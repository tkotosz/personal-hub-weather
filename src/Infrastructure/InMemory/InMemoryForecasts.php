<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Forecasts;
use App\Domain\KeptForecast;
use App\Domain\Place;
use App\Domain\PlaceId;

/** The forecasts in memory, beside the places they are for: for the tests. */
final class InMemoryForecasts implements Forecasts
{
    /** @var array<string, KeptForecast> */
    private array $kept = [];

    public function __construct(private readonly InMemoryPlaces $places)
    {
    }

    public function of(PlaceId $place): KeptForecast
    {
        return $this->isThere($place) ? $this->kept[$place->asString()] ?? KeptForecast::none() : KeptForecast::none();
    }

    public function keep(PlaceId $place, KeptForecast $forecast): void
    {
        if ($this->isThere($place)) {
            $this->kept[$place->asString()] = $forecast;
        }
    }

    private function isThere(PlaceId $id): bool
    {
        return array_any($this->places->all(), static fn (Place $place): bool => $place->id->equals($id));
    }
}
