<?php

declare(strict_types=1);

namespace App\Application\RemovePlace\Component;

use App\Application\RemovePlace\Data\PlaceToRemove;
use App\Application\RemovePlace\Data\Removed;
use App\Domain\NoSuchPlace;
use App\Domain\PlaceId;
use App\Domain\Places;

/** Done in the store; what can be no id is no place. */
final readonly class RemoveIt
{
    public function __construct(private Places $places)
    {
    }

    public function __invoke(PlaceToRemove $command): Removed|NoSuchPlace
    {
        $id = PlaceId::from($command->id);

        return $id instanceof PlaceId && $this->places->remove($id) ? new Removed() : new NoSuchPlace();
    }
}
