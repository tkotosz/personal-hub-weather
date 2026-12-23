<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** The weather when the forecast was made; temperatures in °C. */
final readonly class Now
{
    public function __construct(
        public DateTimeImmutable $at,
        public float $temperature,
        public float $feelsLike,
        public Sky $sky,
        public bool $daylight,
        public Wind $wind,
    ) {
    }
}
