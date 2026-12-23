<?php

declare(strict_types=1);

namespace App\Application\FindPlaces\Data;

use App\Domain\FoundPlace;

/** The best match first. */
final readonly class FoundPlaces
{
    /** @param list<FoundPlace> $places */
    public function __construct(public array $places)
    {
    }
}
