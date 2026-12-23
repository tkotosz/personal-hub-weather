<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** An hour of the forecast; rain and snow together are precipitation, in mm of water. */
final readonly class HourAhead
{
    public function __construct(
        public DateTimeImmutable $startsAt,
        public float $temperature,
        public Sky $sky,
        public bool $daylight,
        public ?int $precipitationChance,
        public float $precipitation,
        public Wind $wind,
    ) {
    }
}
