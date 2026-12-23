<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Coordinates;
use App\Domain\Day;
use App\Domain\DayAhead;
use App\Domain\Forecast;
use App\Domain\FoundPlace;
use App\Domain\HourAhead;
use App\Domain\InvalidValue;
use App\Domain\Now;
use App\Domain\Place;
use App\Domain\PlaceId;
use App\Domain\PlaceName;
use App\Domain\Sky;
use App\Domain\TimeZone;
use App\Domain\Wind;
use LogicException;
use Safe\DateTimeImmutable;

/** Valid places and forecasts for the tests, made up. */
final readonly class Made
{
    public static function id(int $number): PlaceId
    {
        return self::valid(PlaceId::from(sprintf('01a00000-0000-7000-8000-%012d', $number)));
    }

    public static function place(
        int $number,
        string $name = 'Riverton',
        float $latitude = 10.0,
        string $timeZone = 'UTC',
    ): Place {
        return new Place(
            self::id($number),
            self::valid(PlaceName::from($name)),
            'Westland',
            self::valid(Coordinates::from($latitude, 20.0)),
            self::valid(TimeZone::from($timeZone)),
        );
    }

    public static function found(string $name, string $region): FoundPlace
    {
        return new FoundPlace(
            self::valid(PlaceName::from($name)),
            $region,
            self::valid(Coordinates::from(10.0, 20.0)),
            self::valid(TimeZone::from('UTC')),
        );
    }

    public static function forecast(string $from, int $hours, string $firstDay, int $days): Forecast
    {
        $start = new DateTimeImmutable("{$from}Z");
        $day = new DateTimeImmutable("{$firstDay}T00:00:00Z");
        $ahead = [];
        for ($i = 0; $i < $hours; ++$i) {
            $at = $start->modify("+$i hours");
            $ahead[] = new HourAhead($at, 4.5 + $i, Sky::Rain, true, 80, 1.2, new Wind(3.5, 8.0, 330));
        }
        $daysAhead = [];
        for ($i = 0; $i < $days; ++$i) {
            $at = $day->modify("+$i days");
            $daysAhead[] = new DayAhead(
                self::valid(Day::from($at->format('Y-m-d'))),
                8.1,
                -2.4,
                Sky::Snow,
                $i === 0 ? 60 : null,
                3.4,
                12.5,
                $i === 0 ? 1.25 : null,
                $i === 0 ? $at->modify('+7 hours') : null,
                $i === 0 ? $at->modify('+15 hours') : null,
            );
        }

        return new Forecast(
            new Now($start, 4.5, 1.9, Sky::PartlyCloudy, false, new Wind(3.0, 7.5, 325)),
            $ahead,
            $daysAhead,
        );
    }

    /**
     * @template T of object
     * @param T|InvalidValue $made
     * @return T
     */
    private static function valid(object $made): object
    {
        return $made instanceof InvalidValue ? throw new LogicException("No valid $made->what") : $made;
    }
}
