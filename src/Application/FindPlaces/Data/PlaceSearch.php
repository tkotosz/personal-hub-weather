<?php

declare(strict_types=1);

namespace App\Application\FindPlaces\Data;

/** What the owner typed. */
final readonly class PlaceSearch
{
    public function __construct(public string $name)
    {
    }
}
