<?php

declare(strict_types=1);

namespace App\Application\ShowWeather\Component;

use App\Application\PlaceWeather;
use App\Application\ShowWeather\Data\Weather;
use App\Application\ShowWeather\Data\WeatherQuery;
use App\Domain\Forecasts;
use App\Domain\Place;
use App\Domain\PlaceName;
use App\Domain\Places;
use Psr\Clock\ClockInterface;

/** The places and their forecasts read from the store: the source is never waited for here. */
final readonly class ReadWeather
{
    public function __construct(
        private Places $places,
        private Forecasts $forecasts,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(WeatherQuery $query): Weather
    {
        $now = $this->clock->now();
        $wanted = array_filter(
            $this->places->all(),
            static fn (Place $place): bool => $query->place === null || self::is($place, $query->place),
        );

        return new Weather(array_values(array_map(
            fn (Place $place): PlaceWeather => new PlaceWeather(
                $place,
                $this->forecasts->of($place->id)->aheadOf($now, $place->timeZone),
            ),
            $wanted,
        )));
    }

    private static function is(Place $place, string $wanted): bool
    {
        $name = PlaceName::from($wanted);

        return $place->id->asString() === strtolower($wanted)
            || ($name instanceof PlaceName && $name->equals($place->name));
    }
}
