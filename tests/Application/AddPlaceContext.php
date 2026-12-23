<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\AddPlace\AddPlace;
use App\Application\AddPlace\Data\PlaceToAdd;
use App\Domain\InvalidValue;
use App\Domain\PlaceAlreadyThere;
use App\Domain\TooManyPlaces;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the AddPlace use case (features/add_place.feature). */
final class AddPlaceContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly LastResult $lastResult)
    {
    }

    #[When('/^the owner adds "([^"]*)" at (-?[\d.]+), (-?[\d.]+)$/')]
    public function theOwnerAdds(string $name, float $latitude, float $longitude): void
    {
        $this->lastResult->value = $this->pipelines->run(
            AddPlace::class,
            new PlaceToAdd($name, '', $latitude, $longitude, 'UTC'),
        );
    }

    #[Then('it is refused as followed already')]
    public function itIsRefusedAsFollowedAlready(): void
    {
        Assert::isInstanceOf($this->lastResult->value, PlaceAlreadyThere::class);
    }

    #[Then('it is refused as one too many')]
    public function itIsRefusedAsOneTooMany(): void
    {
        Assert::isInstanceOf($this->lastResult->value, TooManyPlaces::class);
    }

    #[Then('it is refused for its :what')]
    public function itIsRefusedForIts(string $what): void
    {
        Assert::isInstanceOf($this->lastResult->value, InvalidValue::class);
        Assert::same($this->lastResult->value->what, $what);
    }
}
