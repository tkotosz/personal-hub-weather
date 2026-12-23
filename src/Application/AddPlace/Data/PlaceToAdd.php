<?php

declare(strict_types=1);

namespace App\Application\AddPlace\Data;

/** The command: a place, as `FindPlaces` found it or as the owner names it. */
final readonly class PlaceToAdd
{
    public function __construct(
        public string $name,
        public string $region,
        public float $latitude,
        public float $longitude,
        public string $timeZone,
    ) {
    }
}
