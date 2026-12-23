<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\PutPlaceFirst\Data\NowFirst;
use App\Application\PutPlaceFirst\Data\PlaceToPutFirst;
use App\Application\PutPlaceFirst\PutPlaceFirst;
use App\Domain\Places;
use Behat\Behat\Context\Context;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the PutPlaceFirst use case (features/put_place_first.feature). */
final class PutPlaceFirstContext implements Context
{
    public function __construct(private readonly Pipelines $pipelines, private readonly Places $places)
    {
    }

    #[When('the owner puts :name first')]
    public function theOwnerPutsFirst(string $name): void
    {
        foreach ($this->places->all() as $place) {
            if ($place->name->asString() === $name) {
                Assert::isInstanceOf($this->pipelines->run(
                    PutPlaceFirst::class,
                    new PlaceToPutFirst($place->id->asString()),
                ), NowFirst::class);
            }
        }
    }
}
