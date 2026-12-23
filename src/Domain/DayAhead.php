<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** A day of the forecast, as the days are at the place. Gusts in m/s. Near the poles the sun may not rise or set. */
final readonly class DayAhead
{
    public function __construct(
        public Day $day,
        public float $high,
        public float $low,
        public Sky $sky,
        public ?int $precipitationChance,
        public float $precipitation,
        public float $gusts,
        public ?float $uvIndex,
        public ?DateTimeImmutable $sunrise,
        public ?DateTimeImmutable $sunset,
    ) {
    }
}
