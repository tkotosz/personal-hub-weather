<?php

declare(strict_types=1);

namespace App\Application\RemovePlace;

use App\Application\RemovePlace\Component\RemoveIt;
use App\Application\RemovePlace\Data\PlaceToRemove;
use App\Application\RemovePlace\Data\Removed;
use App\Domain\NoSuchPlace;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a place removed with its forecast. */
final readonly class RemovePlace
{
    /** @return Pipeline<PlaceToRemove, Removed, NoSuchPlace|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PlaceToRemove::class, 'Remove place')
            ->pipe(RemoveIt::class);
    }
}
