<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/** The places kept, in the owner's order. The store can be down: that throws. */
interface Places
{
    public function nextId(): PlaceId;

    /**
     * @return list<Place>
     * @throws RuntimeException the store is down
     */
    public function all(): array;

    /**
     * Kept after the others.
     *
     * @throws RuntimeException the store is down
     */
    public function add(Place $place): Place|PlaceAlreadyThere;

    /**
     * Removed with its forecast.
     *
     * @return bool whether it was there
     * @throws RuntimeException the store is down
     */
    public function remove(PlaceId $id): bool;

    /**
     * @return bool whether it was there
     * @throws RuntimeException the store is down
     */
    public function putFirst(PlaceId $id): bool;
}
