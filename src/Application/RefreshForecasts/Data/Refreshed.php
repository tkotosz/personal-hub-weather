<?php

declare(strict_types=1);

namespace App\Application\RefreshForecasts\Data;

/** How many places got a new forecast, and for how many the source gave none. */
final readonly class Refreshed
{
    public function __construct(public int $fetched, public int $failed)
    {
    }
}
