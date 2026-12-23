<?php

declare(strict_types=1);

namespace App\Application\ShowWeather;

use App\Application\ShowWeather\Component\ReadWeather;
use App\Application\ShowWeather\Data\Weather;
use App\Application\ShowWeather\Data\WeatherQuery;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\Pipeline;

/** The use case: the places in the owner's order, each with what is ahead of its last forecast. */
final readonly class ShowWeather
{
    /** @return Pipeline<WeatherQuery, Weather, BrokenPipe> */
    public function __invoke(): Pipeline
    {
        return Pipeline::for(WeatherQuery::class, 'Show weather')
            ->pipe(ReadWeather::class);
    }
}
