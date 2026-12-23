<?php

declare(strict_types=1);

namespace App\Infrastructure\InMemory;

use App\Domain\Place;
use App\Domain\PlaceAlreadyThere;
use App\Domain\PlaceId;
use App\Domain\Places;
use RuntimeException;

/** The places in memory: for the tests. */
final class InMemoryPlaces implements Places
{
    /** @var list<Place> */
    private array $places = [];

    private int $given = 0;

    public function nextId(): PlaceId
    {
        $id = PlaceId::from(sprintf('00000000-0000-7000-8000-%012d', ++$this->given));

        return $id instanceof PlaceId ? $id : throw new RuntimeException('A UUID that is no id');
    }

    public function all(): array
    {
        return $this->places;
    }

    public function add(Place $place): Place|PlaceAlreadyThere
    {
        foreach ($this->places as $kept) {
            if ($kept->coordinates->equals($place->coordinates)) {
                return new PlaceAlreadyThere();
            }
        }
        $this->places[] = $place;

        return $place;
    }

    public function remove(PlaceId $id): bool
    {
        $before = count($this->places);
        $this->places = $this->without($id);

        return count($this->places) < $before;
    }

    public function putFirst(PlaceId $id): bool
    {
        foreach ($this->places as $place) {
            if ($place->id->equals($id)) {
                $this->places = [$place, ...$this->without($id)];

                return true;
            }
        }

        return false;
    }

    /** @return list<Place> */
    private function without(PlaceId $id): array
    {
        return array_values(array_filter($this->places, static fn (Place $place): bool => !$place->id->equals($id)));
    }
}
