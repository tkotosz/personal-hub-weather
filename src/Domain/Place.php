<?php

declare(strict_types=1);

namespace App\Domain;

/** A place the owner wants the weather of. The region (`Provence, France`) tells two of one name apart. */
final readonly class Place
{
    public function __construct(
        public PlaceId $id,
        public PlaceName $name,
        public string $region,
        public Coordinates $coordinates,
        public TimeZone $timeZone,
    ) {
    }
}
