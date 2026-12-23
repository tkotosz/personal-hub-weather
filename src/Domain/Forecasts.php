<?php

declare(strict_types=1);

namespace App\Domain;

use RuntimeException;

/** The last forecast of each place. The store can be down: that throws. */
interface Forecasts
{
    /** @throws RuntimeException the store is down */
    public function of(PlaceId $place): KeptForecast;

    /**
     * Replaces the place's. A place removed meanwhile gets none.
     *
     * @throws RuntimeException the store is down
     */
    public function keep(PlaceId $place, KeptForecast $forecast): void;
}
