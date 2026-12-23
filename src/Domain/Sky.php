<?php

declare(strict_types=1);

namespace App\Domain;

/** What the sky does, in the few kinds a forecast is told in. */
enum Sky: string
{
    case Clear = 'CLEAR';
    case MostlyClear = 'MOSTLY_CLEAR';
    case PartlyCloudy = 'PARTLY_CLOUDY';
    case Overcast = 'OVERCAST';
    case Fog = 'FOG';
    case Drizzle = 'DRIZZLE';
    case Rain = 'RAIN';
    case HeavyRain = 'HEAVY_RAIN';
    case Showers = 'SHOWERS';
    case FreezingRain = 'FREEZING_RAIN';
    case Snow = 'SNOW';
    case HeavySnow = 'HEAVY_SNOW';
    case Thunderstorm = 'THUNDERSTORM';
    /** The source has a kind of weather this service does not know. */
    case Unknown = 'UNKNOWN';

    /** From a WMO weather code (table 4677, the part forecasts use). */
    public static function ofWmoCode(int $code): self
    {
        return match ($code) {
            0 => self::Clear,
            1 => self::MostlyClear,
            2 => self::PartlyCloudy,
            3 => self::Overcast,
            45, 48 => self::Fog,
            51, 53, 55 => self::Drizzle,
            61, 63 => self::Rain,
            65, 82 => self::HeavyRain,
            80, 81 => self::Showers,
            56, 57, 66, 67 => self::FreezingRain,
            71, 73, 77, 85 => self::Snow,
            75, 86 => self::HeavySnow,
            95, 96, 99 => self::Thunderstorm,
            default => self::Unknown,
        };
    }
}
