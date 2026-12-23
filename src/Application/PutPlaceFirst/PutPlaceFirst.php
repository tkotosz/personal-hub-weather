<?php

declare(strict_types=1);

namespace App\Application\PutPlaceFirst;

use App\Application\PutPlaceFirst\Component\MoveIt;
use App\Application\PutPlaceFirst\Data\NowFirst;
use App\Application\PutPlaceFirst\Data\PlaceToPutFirst;
use App\Domain\NoSuchPlace;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a place put before the others: Home shows the first one. */
final readonly class PutPlaceFirst
{
    /** @return Pipeline<PlaceToPutFirst, NowFirst, NoSuchPlace|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PlaceToPutFirst::class, 'Put place first')
            ->pipe(MoveIt::class);
    }
}
