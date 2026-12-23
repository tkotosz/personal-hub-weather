<?php

declare(strict_types=1);

namespace App\Domain;

/** A place the source knows by a name, not kept. */
final readonly class FoundPlace
{
    public function __construct(
        public PlaceName $name,
        public string $region,
        public Coordinates $coordinates,
        public TimeZone $timeZone,
    ) {
    }
}
