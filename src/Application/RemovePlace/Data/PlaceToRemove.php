<?php

declare(strict_types=1);

namespace App\Application\RemovePlace\Data;

/** The command: the place's id. */
final readonly class PlaceToRemove
{
    public function __construct(public string $id)
    {
    }
}
