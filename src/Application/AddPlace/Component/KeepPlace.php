<?php

declare(strict_types=1);

namespace App\Application\AddPlace\Component;

use App\Domain\Place;
use App\Domain\PlaceAlreadyThere;
use App\Domain\Places;
use App\Domain\TooManyPlaces;

/** Kept, unless it is there already or there are too many. */
final readonly class KeepPlace
{
    public function __construct(private Places $places)
    {
    }

    public function __invoke(Place $place): Place|PlaceAlreadyThere|TooManyPlaces
    {
        return count($this->places->all()) >= TooManyPlaces::MOST ? new TooManyPlaces() : $this->places->add($place);
    }
}
