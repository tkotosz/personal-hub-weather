<?php

declare(strict_types=1);

namespace App\Application\PutPlaceFirst\Data;

/** The command: the place's id. */
final readonly class PlaceToPutFirst
{
    public function __construct(public string $id)
    {
    }
}
