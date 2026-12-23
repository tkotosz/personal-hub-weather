<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddPlace\AddPlace;
use App\Application\AddPlace\Data\PlaceToAdd;
use App\Application\PlaceWeather;
use App\Domain\Forecast;
use App\Domain\Forecasts;
use App\Domain\KeptForecast;
use App\Domain\Place;
use App\Domain\Places;
use App\Infrastructure\InMemory\InMemoryWeatherSource;
use App\Tests\Support\Made;
use App\Tests\Support\TestClock;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use LogicException;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** Steps more than one feature uses: the time, what the source gives, the places followed. */
final class WeatherContext implements Context
{
    private ?Forecast $forecast = null;

    private int $followed = 0;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly Places $places,
        private readonly Forecasts $forecasts,
        private readonly InMemoryWeatherSource $source,
        private readonly TestClock $clock,
    ) {
    }

    #[Given('it is :time in UTC')]
    public function itIs(string $time): void
    {
        $this->clock->set("{$time}Z");
    }

    #[When(':minutes minutes pass')]
    public function minutesPass(int $minutes): void
    {
        $this->clock->pass($minutes * 60);
    }

    #[Given('the source forecasts :hours hours from :from and :days days from :firstDay')]
    public function theSourceForecasts(int $hours, string $from, int $days, string $firstDay): void
    {
        $this->forecast = $this->source->forecast = Made::forecast($from, $hours, $firstDay, $days);
    }

    #[Given('the source does not answer')]
    #[Given('the source stops answering')]
    public function theSourceStopsAnswering(): void
    {
        $this->source->forecast = null;
        $this->source->places = null;
    }

    #[When('the source answers again')]
    public function theSourceAnswersAgain(): void
    {
        $this->source->forecast = $this->forecast;
    }

    #[Given('the owner follows :name')]
    public function theOwnerFollows(string $name): void
    {
        $this->theOwnerFollowsIn($name, 'UTC');
    }

    #[Given('the owner follows :name in the time zone :timeZone')]
    public function theOwnerFollowsIn(string $name, string $timeZone): void
    {
        $place = new PlaceToAdd($name, '', ++$this->followed, 1.0, $timeZone);
        Assert::isInstanceOf($this->pipelines->run(AddPlace::class, $place), PlaceWeather::class);
    }

    #[Given('the owner follows :count places')]
    public function theOwnerFollowsPlaces(int $count): void
    {
        for ($i = 1; $i <= $count; ++$i) {
            $this->theOwnerFollows("Place $i");
        }
    }

    #[Then('the owner follows only :name')]
    public function theOwnerFollowsOnly(string $name): void
    {
        $names = array_map(static fn (Place $place): string => $place->name->asString(), $this->places->all());
        Assert::same($names, [$name]);
    }

    #[Then(':name is followed at :latitude, :longitude')]
    public function isFollowedAt(string $name, float $latitude, float $longitude): void
    {
        $coordinates = $this->place($name)->coordinates;
        Assert::same([$coordinates->latitude, $coordinates->longitude], [$latitude, $longitude]);
    }

    #[Then(':name has a forecast')]
    public function hasAForecast(string $name): void
    {
        Assert::notNull($this->kept($name)->forecast);
    }

    #[Then(':name has no forecast')]
    public function hasNoForecast(string $name): void
    {
        Assert::null($this->kept($name)->forecast);
    }

    #[Then('the forecast of :name is from :time')]
    public function theForecastIsFrom(string $name, string $time): void
    {
        Assert::same($this->kept($name)->fetchedAt?->format('Y-m-d H:i'), $time);
    }

    #[Then('the forecast of :name is marked as an older one')]
    public function theForecastIsMarked(string $name): void
    {
        Assert::true($this->kept($name)->isFailing());
    }

    #[Then('the forecast of :name is not marked as an older one')]
    public function theForecastIsNotMarked(string $name): void
    {
        Assert::false($this->kept($name)->isFailing());
    }

    private function kept(string $name): KeptForecast
    {
        return $this->forecasts->of($this->place($name)->id);
    }

    private function place(string $name): Place
    {
        foreach ($this->places->all() as $place) {
            if ($place->name->asString() === $name) {
                return $place;
            }
        }

        throw new LogicException("$name is not followed");
    }
}
