<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\FindPlaces\Data\FoundPlaces;
use App\Application\FindPlaces\Data\PlaceSearch;
use App\Application\FindPlaces\FindPlaces;
use App\Domain\FoundPlace;
use App\Domain\SourceUnavailable;
use App\Infrastructure\InMemory\InMemoryWeatherSource;
use App\Tests\Support\Made;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the FindPlaces use case (features/find_places.feature). */
final class FindPlacesContext implements Context
{
    private FoundPlaces|SourceUnavailable|null $result = null;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryWeatherSource $source,
    ) {
    }

    #[Given('the source knows :name in :region')]
    public function theSourceKnows(string $name, string $region): void
    {
        $this->source->places[] = Made::found($name, $region);
    }

    #[Then('the search failed')]
    public function theSearchFailed(): void
    {
        Assert::isInstanceOf($this->result, SourceUnavailable::class);
    }

    #[When('the owner looks for :name')]
    public function theOwnerLooksFor(string $name): void
    {
        $found = $this->pipelines->run(FindPlaces::class, new PlaceSearch($name));
        Assert::isInstanceOfAny($found, [FoundPlaces::class, SourceUnavailable::class]);
        $this->result = $found;
    }

    #[Then(':name in :region is found')]
    public function isFound(string $name, string $region): void
    {
        $found = $this->found();
        Assert::count($found, 1);
        Assert::same([$found[0]->name->asString(), $found[0]->region], [$name, $region]);
    }

    #[Then('nothing is found')]
    public function nothingIsFound(): void
    {
        Assert::same($this->found(), []);
    }

    #[Then('the source was not asked')]
    public function theSourceWasNotAsked(): void
    {
        Assert::same($this->source->asked, 0);
    }

    /** @return list<FoundPlace> */
    private function found(): array
    {
        Assert::isInstanceOf($this->result, FoundPlaces::class);

        return $this->result->places;
    }
}
