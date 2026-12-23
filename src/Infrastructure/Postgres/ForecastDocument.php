<?php

declare(strict_types=1);

namespace App\Infrastructure\Postgres;

use App\Domain\Day;
use App\Domain\DayAhead;
use App\Domain\Forecast;
use App\Domain\HourAhead;
use App\Domain\Now;
use App\Domain\Sky;
use App\Domain\Wind;
use App\Infrastructure\Json;
use DateTimeImmutable;
use RuntimeException;

use function Safe\json_decode;
use function Safe\json_encode;

/** A forecast as the JSON document it is kept as, times in Unix time, and read back. */
final readonly class ForecastDocument
{
    public static function write(Forecast $forecast): string
    {
        $now = $forecast->now;

        return json_encode([
            'now' => [
                'at' => $now->at->getTimestamp(),
                'temperature' => $now->temperature,
                'feelsLike' => $now->feelsLike,
                'sky' => $now->sky->value,
                'daylight' => (int) $now->daylight,
                ...self::wind($now->wind),
            ],
            'hours' => array_map(static fn (HourAhead $hour): array => [
                'startsAt' => $hour->startsAt->getTimestamp(),
                'temperature' => $hour->temperature,
                'sky' => $hour->sky->value,
                'daylight' => (int) $hour->daylight,
                'precipitationChance' => $hour->precipitationChance,
                'precipitation' => $hour->precipitation,
                ...self::wind($hour->wind),
            ], $forecast->hours),
            'days' => array_map(static fn (DayAhead $day): array => [
                'day' => $day->day->asString(),
                'high' => $day->high,
                'low' => $day->low,
                'sky' => $day->sky->value,
                'precipitationChance' => $day->precipitationChance,
                'precipitation' => $day->precipitation,
                'gusts' => $day->gusts,
                'uvIndex' => $day->uvIndex,
                'sunrise' => $day->sunrise?->getTimestamp(),
                'sunset' => $day->sunset?->getTimestamp(),
            ], $forecast->days),
        ]);
    }

    /** @return Forecast|null null for a document of another version of this service: the next forecast replaces it */
    public static function read(string $document): ?Forecast
    {
        $json = Json::object(json_decode($document, true));
        try {
            $now = $json->in('now');

            return new Forecast(
                new Now(
                    $now->time('at'),
                    $now->number('temperature'),
                    $now->number('feelsLike'),
                    self::sky($now),
                    $now->int('daylight') === 1,
                    self::windOf($now),
                ),
                array_map(static fn (Json $hour): HourAhead => new HourAhead(
                    $hour->time('startsAt'),
                    $hour->number('temperature'),
                    self::sky($hour),
                    $hour->int('daylight') === 1,
                    $hour->intOrNull('precipitationChance'),
                    $hour->number('precipitation'),
                    self::windOf($hour),
                ), $json->list('hours')),
                array_map(static fn (Json $day): DayAhead => new DayAhead(
                    self::day($day),
                    $day->number('high'),
                    $day->number('low'),
                    self::sky($day),
                    $day->intOrNull('precipitationChance'),
                    $day->number('precipitation'),
                    $day->number('gusts'),
                    $day->numberOrNull('uvIndex'),
                    self::time($day, 'sunrise'),
                    self::time($day, 'sunset'),
                ), $json->list('days')),
            );
        } catch (RuntimeException) {
            return null;
        }
    }

    /** @return array{wind: float, windGusts: float, windDirection: int} */
    private static function wind(Wind $wind): array
    {
        return ['wind' => $wind->speed, 'windGusts' => $wind->gusts, 'windDirection' => $wind->direction];
    }

    private static function windOf(Json $values): Wind
    {
        return new Wind($values->number('wind'), $values->number('windGusts'), $values->int('windDirection'));
    }

    private static function sky(Json $values): Sky
    {
        return Sky::tryFrom($values->text('sky')) ?? Sky::Unknown;
    }

    private static function day(Json $values): Day
    {
        $day = Day::from($values->text('day'));

        return $day instanceof Day ? $day : throw new RuntimeException('No day');
    }

    private static function time(Json $values, string $name): ?DateTimeImmutable
    {
        return $values->has($name) ? $values->time($name) : null;
    }
}
