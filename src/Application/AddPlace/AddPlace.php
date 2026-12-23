<?php

declare(strict_types=1);

namespace App\Application\AddPlace;

use App\Application\AddPlace\Component\CheckPlace;
use App\Application\AddPlace\Component\FetchFirst;
use App\Application\AddPlace\Component\KeepPlace;
use App\Application\AddPlace\Data\PlaceToAdd;
use App\Application\PlaceWeather;
use App\Domain\InvalidValue;
use App\Domain\PlaceAlreadyThere;
use App\Domain\TooManyPlaces;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a place checked, kept after the others, and its first forecast asked for at once. */
final readonly class AddPlace
{
    /** @return Pipeline<PlaceToAdd, PlaceWeather, InvalidValue|TooManyPlaces|PlaceAlreadyThere|BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(PlaceToAdd::class, 'Add place')
            ->pipe(CheckPlace::class)
            ->pipe(KeepPlace::class)
            ->pipe(FetchFirst::class);
    }
}
