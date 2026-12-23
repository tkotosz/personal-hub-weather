<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\RemovePlace\Data\PlaceToRemove;
use App\Application\RemovePlace\RemovePlace;
use App\Domain\NoSuchPlace;
use App\Domain\Places;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the RemovePlace use case (features/remove_place.feature). */
final class RemovePlaceContext implements Context
{
    private string $removed = '';

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly Places $places,
        private readonly LastResult $lastResult,
    ) {
    }

    #[When('the owner removes :name')]
    public function theOwnerRemoves(string $name): void
    {
        foreach ($this->places->all() as $place) {
            if ($place->name->asString() === $name) {
                $this->removed = $place->id->asString();
            }
        }
        $this->theOwnerRemovesItAgain();
    }

    #[When('the owner removes the same place again')]
    public function theOwnerRemovesItAgain(): void
    {
        $this->lastResult->value = $this->pipelines->run(RemovePlace::class, new PlaceToRemove($this->removed));
    }

    #[Then('there is no such place')]
    public function thereIsNoSuchPlace(): void
    {
        Assert::isInstanceOf($this->lastResult->value, NoSuchPlace::class);
    }
}
