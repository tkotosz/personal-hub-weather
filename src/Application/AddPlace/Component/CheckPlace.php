<?php

declare(strict_types=1);

namespace App\Application\AddPlace\Component;

use App\Application\AddPlace\Data\PlaceToAdd;
use App\Domain\Coordinates;
use App\Domain\InvalidValue;
use App\Domain\Place;
use App\Domain\PlaceName;
use App\Domain\Places;
use App\Domain\TimeZone;

/** Each part checked: a place, or the first part that is not valid. */
final readonly class CheckPlace
{
    private const int LONGEST_REGION = 200;

    public function __construct(private Places $places)
    {
    }

    public function __invoke(PlaceToAdd $command): Place|InvalidValue
    {
        $name = PlaceName::from($command->name);
        $region = trim($command->region);
        $coordinates = Coordinates::from($command->latitude, $command->longitude);
        $timeZone = TimeZone::from($command->timeZone);

        return match (true) {
            $name instanceof InvalidValue => $name,
            mb_strlen($region) > self::LONGEST_REGION => new InvalidValue('region'),
            $coordinates instanceof InvalidValue => $coordinates,
            $timeZone instanceof InvalidValue => $timeZone,
            default => new Place($this->places->nextId(), $name, $region, $coordinates, $timeZone),
        };
    }
}
