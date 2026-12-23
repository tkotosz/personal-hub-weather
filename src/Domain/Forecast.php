<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;

/** A forecast as the source gave it: the weather then, the hours and the days after it. */
final readonly class Forecast
{
    /**
     * @param list<HourAhead> $hours
     * @param list<DayAhead> $days
     */
    public function __construct(public Now $now, public array $hours, public array $days)
    {
    }

    /** What of it is not over yet: from the hour and the day it is at the place. */
    public function from(DateTimeImmutable $time, TimeZone $timeZone): self
    {
        $anHourAgo = $time->getTimestamp() - 3600;
        $today = $timeZone->dayAt($time);

        return new self(
            $this->now,
            array_values(array_filter(
                $this->hours,
                static fn (HourAhead $hour): bool => $hour->startsAt->getTimestamp() > $anHourAgo,
            )),
            array_values(array_filter($this->days, static fn (DayAhead $day): bool => !$day->day->isBefore($today))),
        );
    }
}
