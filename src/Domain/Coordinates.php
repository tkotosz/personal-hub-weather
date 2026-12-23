<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/**
 * Where a place is, always rounded to two decimals, about a kilometer: enough for a forecast, and the
 * exact spot is neither kept nor sent to the source.
 */
final readonly class Coordinates
{
    #[NoThrow]
    private function __construct(public float $latitude, public float $longitude)
    {
    }

    #[NoThrow]
    public static function from(float $latitude, float $longitude): self|InvalidValue
    {
        return abs($latitude) <= 90 && abs($longitude) <= 180
            ? new self(round($latitude, 2), round($longitude, 2))
            : new InvalidValue('coordinates');
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->latitude === $other->latitude && $this->longitude === $other->longitude;
    }
}
