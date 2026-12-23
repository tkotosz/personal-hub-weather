<?php

declare(strict_types=1);

namespace App\Application\RefreshForecasts;

use App\Application\RefreshForecasts\Component\FetchDue;
use App\Application\RefreshForecasts\Data\RefreshDue;
use App\Application\RefreshForecasts\Data\Refreshed;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: a new forecast for each place whose last one is old enough. */
final readonly class RefreshForecasts
{
    /** @return Pipeline<RefreshDue, Refreshed, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(RefreshDue::class, 'Refresh forecasts')
            ->pipe(FetchDue::class);
    }
}
