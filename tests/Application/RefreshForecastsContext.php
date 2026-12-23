<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\RefreshForecasts\Data\RefreshDue;
use App\Application\RefreshForecasts\Data\Refreshed;
use App\Application\RefreshForecasts\RefreshForecasts;
use App\Infrastructure\InMemory\InMemoryWeatherSource;
use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Turnout\Pipelines;
use Webmozart\Assert\Assert;

/** The steps of the RefreshForecasts use case (features/refresh_forecasts.feature). */
final class RefreshForecastsContext implements Context
{
    private int $askedBefore = 0;

    public function __construct(
        private readonly Pipelines $pipelines,
        private readonly InMemoryWeatherSource $source,
    ) {
    }

    #[When('the hub refreshes the forecasts')]
    public function theHubRefreshes(): void
    {
        $this->askedBefore = $this->source->asked;
        Assert::isInstanceOf($this->pipelines->run(RefreshForecasts::class, new RefreshDue()), Refreshed::class);
    }

    #[Then('the source was asked again')]
    public function theSourceWasAskedAgain(): void
    {
        Assert::same($this->source->asked, $this->askedBefore + 1);
    }

    #[Then('the source was not asked again')]
    public function theSourceWasNotAskedAgain(): void
    {
        Assert::same($this->source->asked, $this->askedBefore);
    }
}
