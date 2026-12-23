<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\PlaceWeather;
use App\Application\ShowWeather\Data\Weather;
use App\Application\ShowWeather\Data\WeatherQuery;
use App\Application\ShowWeather\ShowWeather;
use App\Domain\Forecast;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use LogicException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the ShowWeather use case (features/show_weather.feature). */
final class ShowWeatherContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('the owner looks at the weather')]
    public function theOwnerLooks(): void
    {
        $this->lastResult->value = $this->pipelines->run(ShowWeather::class, new WeatherQuery());
    }

    #[When('the owner looks at the weather in :place')]
    public function theOwnerLooksIn(string $place): void
    {
        $this->lastResult->value = $this->pipelines->run(ShowWeather::class, new WeatherQuery($place));
    }

    #[Then('the places are :names')]
    public function thePlacesAre(string $names): void
    {
        Assert::same(array_map(
            static fn (PlaceWeather $weather): string => $weather->place->name->asString(),
            $this->weather()->places,
        ), explode(', ', $names));
    }

    #[Then('there is no place')]
    public function thereIsNoPlace(): void
    {
        Assert::same($this->weather()->places, []);
    }

    #[Then(':name has :count hours ahead, the first at :time')]
    public function hasHoursAhead(string $name, int $count, string $time): void
    {
        $hours = $this->forecast($name)->hours;
        Assert::count($hours, $count);
        Assert::same($hours[0]->startsAt->format('Y-m-d H:i'), $time);
    }

    #[Then(':name has :count days ahead, the first :day')]
    public function hasDaysAhead(string $name, int $count, string $day): void
    {
        $days = $this->forecast($name)->days;
        Assert::count($days, $count);
        Assert::same($days[0]->day->asString(), $day);
    }

    private function forecast(string $name): Forecast
    {
        foreach ($this->weather()->places as $weather) {
            if ($weather->place->name->asString() === $name && $weather->kept->forecast !== null) {
                return $weather->kept->forecast;
            }
        }

        throw new LogicException("$name has no forecast");
    }

    private function weather(): Weather
    {
        Assert::isInstanceOf($this->lastResult->value, Weather::class);

        return $this->lastResult->value;
    }
}
