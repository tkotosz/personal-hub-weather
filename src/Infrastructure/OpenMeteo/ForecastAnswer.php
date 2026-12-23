<?php

declare(strict_types=1);

namespace App\Infrastructure\OpenMeteo;

use App\Domain\DayAhead;
use App\Domain\Forecast;
use App\Domain\HourAhead;
use App\Domain\Now;
use App\Domain\Sky;
use App\Domain\TimeZone;
use App\Domain\Wind;
use App\Infrastructure\Json;
use RuntimeException;

/** Open-Meteo's answer read as a forecast. */
final readonly class ForecastAnswer
{
    /** @throws RuntimeException it is no forecast */
    public static function read(Json $answer, TimeZone $timeZone): Forecast
    {
        $now = $answer->in('current');

        return new Forecast(
            new Now(
                $now->time('time'),
                $now->number('temperature_2m'),
                $now->number('apparent_temperature'),
                Sky::ofWmoCode($now->int('weather_code')),
                $now->int('is_day') === 1,
                self::wind($now),
            ),
            array_map(static fn (Json $hour): HourAhead => new HourAhead(
                $hour->time('time'),
                $hour->number('temperature_2m'),
                Sky::ofWmoCode($hour->int('weather_code')),
                $hour->int('is_day') === 1,
                $hour->intOrNull('precipitation_probability'),
                $hour->numberOrNull('precipitation') ?? 0.0,
                self::wind($hour),
            ), $answer->in('hourly')->rows('time')),
            array_map(static fn (Json $day): DayAhead => new DayAhead(
                $timeZone->dayAt($day->time('time')),
                $day->number('temperature_2m_max'),
                $day->number('temperature_2m_min'),
                Sky::ofWmoCode($day->int('weather_code')),
                $day->intOrNull('precipitation_probability_max'),
                $day->numberOrNull('precipitation_sum') ?? 0.0,
                $day->number('wind_gusts_10m_max'),
                $day->numberOrNull('uv_index_max'),
                // zero, or nothing, on a day the sun does not rise or set
                $day->intOrNull('sunrise') > 0 ? $day->time('sunrise') : null,
                $day->intOrNull('sunset') > 0 ? $day->time('sunset') : null,
            ), $answer->in('daily')->rows('time')),
        );
    }

    private static function wind(Json $values): Wind
    {
        return new Wind(
            $values->number('wind_speed_10m'),
            $values->number('wind_gusts_10m'),
            $values->int('wind_direction_10m'),
        );
    }
}
