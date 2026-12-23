<?php

declare(strict_types=1);

namespace App\Application\FindPlaces;

use App\Application\FindPlaces\Component\AskSource;
use App\Application\FindPlaces\Data\FoundPlaces;
use App\Application\FindPlaces\Data\PlaceSearch;
use App\Domain\SourceUnavailable;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: places by a name, to add one of them. */
final readonly class FindPlaces
{
    /** @return Pipeline<PlaceSearch, FoundPlaces, SourceUnavailable|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PlaceSearch::class, 'Find places')
            ->pipe(AskSource::class);
    }
}
