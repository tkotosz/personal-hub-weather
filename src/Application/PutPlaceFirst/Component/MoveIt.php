<?php

declare(strict_types=1);

namespace App\Application\PutPlaceFirst\Component;

use App\Application\PutPlaceFirst\Data\NowFirst;
use App\Application\PutPlaceFirst\Data\PlaceToPutFirst;
use App\Domain\NoSuchPlace;
use App\Domain\PlaceId;
use App\Domain\Places;

/** Done in the store; what can be no id is no place. */
final readonly class MoveIt
{
    public function __construct(private Places $places)
    {
    }

    public function __invoke(PlaceToPutFirst $command): NowFirst|NoSuchPlace
    {
        $id = PlaceId::from($command->id);

        return $id instanceof PlaceId && $this->places->putFirst($id) ? new NowFirst() : new NoSuchPlace();
    }
}
