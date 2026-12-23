<?php

declare(strict_types=1);

namespace App\Application\FindPlaces\Component;

use App\Application\FindPlaces\Data\FoundPlaces;
use App\Application\FindPlaces\Data\PlaceSearch;
use App\Domain\PlaceName;
use App\Domain\SourceUnavailable;
use App\Domain\WeatherSource;

/** The source asked; what can be no name finds nothing, without asking. */
final readonly class AskSource
{
    public function __construct(private WeatherSource $source)
    {
    }

    public function __invoke(PlaceSearch $search): FoundPlaces|SourceUnavailable
    {
        $name = PlaceName::from($search->name);
        $found = $name instanceof PlaceName ? $this->source->placesNamed($name) : [];

        return $found instanceof SourceUnavailable ? $found : new FoundPlaces($found);
    }
}
