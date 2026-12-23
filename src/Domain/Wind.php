<?php

declare(strict_types=1);

namespace App\Domain;

/** The wind 10 m above open ground, in m/s; the direction is where it comes from, in degrees (0 is north). */
final readonly class Wind
{
    public function __construct(public float $speed, public float $gusts, public int $direction)
    {
    }
}
