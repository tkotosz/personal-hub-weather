<?php

declare(strict_types=1);

namespace App\Presentation\Http\GraphQL;

use App\Application\AddPlace\AddPlace;
use App\Application\AddPlace\Data\PlaceToAdd;
use App\Application\FindPlaces\Data\FoundPlaces;
use App\Application\FindPlaces\Data\PlaceSearch;
use App\Application\FindPlaces\FindPlaces;
use App\Application\PlaceWeather;
use App\Application\PutPlaceFirst\Data\PlaceToPutFirst;
use App\Application\PutPlaceFirst\PutPlaceFirst;
use App\Application\RemovePlace\Data\PlaceToRemove;
use App\Application\RemovePlace\RemovePlace;
use App\Application\ShowWeather\Data\WeatherQuery;
use App\Application\ShowWeather\ShowWeather;
use App\Domain\DayAhead;
use App\Domain\FoundPlace;
use App\Domain\HourAhead;
use App\Domain\InvalidValue;
use App\Domain\NoSuchPlace;
use App\Domain\Now;
use App\Domain\PlaceAlreadyThere;
use App\Domain\SourceUnavailable;
use App\Domain\TooManyPlaces;
use App\Domain\Wind;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Tkotosz\GraphQLFederation\Subgraph;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipelines;

use function Safe\file_get_contents;

/**
 * The admin GraphQL subgraph (`schema/admin.graphql`, a Federation v2 subgraph): each field that needs one
 * resolved by running a use case. Expected problems come back as `userErrors`; a store that is down (a
 * `BrokenPipe`) is a GraphQL error, as the conventions say.
 */
final class AdminSubgraph
{
    private ?Subgraph $subgraph = null;

    public function __construct(private readonly Pipelines $pipelines)
    {
    }

    public function subgraph(): Subgraph
    {
        return $this->subgraph ??= new Subgraph(
            sdl: file_get_contents(dirname(__DIR__, 4) . '/schema/admin.graphql'),
            resolvers: [
                'Query.weatherPlaces' => fn (): array => $this->weather(new WeatherQuery()),
                'Query.weather' => fn (mixed $root, array $args): ?array => $this->weather(
                    new WeatherQuery(is_string($args['place'] ?? null) ? $args['place'] : null),
                )[0] ?? null,
                'Query.findWeatherPlaces' => fn (mixed $root, array $args): array => $this->find($args),
                'Mutation.addWeatherPlace' => fn (mixed $root, array $args): array => $this->add($args),
                'Mutation.removeWeatherPlace' => fn (mixed $root, array $args): array => $this->changed(
                    $this->pipelines->run(RemovePlace::class, new PlaceToRemove(self::text($args, 'id'))),
                ),
                'Mutation.promoteWeatherPlace' => fn (mixed $root, array $args): array => $this->changed(
                    $this->pipelines->run(PutPlaceFirst::class, new PlaceToPutFirst(self::text($args, 'id'))),
                ),
            ],
        );
    }

    /** @return list<array<string, mixed>> */
    private function weather(WeatherQuery $query): array
    {
        $weather = $this->pipelines->run(ShowWeather::class, $query);
        if ($weather instanceof BrokenPipe) {
            throw new RuntimeException('The weather could not be read', 0, $weather->exception);
        }

        return array_map(self::place(...), $weather->places);
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function find(array $args): array
    {
        $found = $this->pipelines->run(FindPlaces::class, new PlaceSearch(self::text($args, 'name')));

        return match (true) {
            $found instanceof FoundPlaces => [
                'places' => array_map(self::found(...), $found->places),
                'problem' => null,
            ],
            $found instanceof SourceUnavailable => ['places' => [], 'problem' => $found->reason],
            $found instanceof BrokenPipe => throw new RuntimeException(
                'Places could not be looked up',
                0,
                $found->exception,
            ),
        };
    }

    /**
     * @param array<string, mixed> $args
     * @return array<string, mixed>
     */
    private function add(array $args): array
    {
        $input = is_array($args['input'] ?? null) ? $args['input'] : [];
        $added = $this->pipelines->run(AddPlace::class, new PlaceToAdd(
            self::text($input, 'name'),
            self::text($input, 'region'),
            self::number($input, 'latitude'),
            self::number($input, 'longitude'),
            self::text($input, 'timeZone'),
        ));

        return match (true) {
            $added instanceof PlaceWeather => ['place' => self::place($added), 'userErrors' => []],
            $added instanceof InvalidValue => self::refused(
                ['input', $added->what === 'coordinates' ? 'latitude' : $added->what],
                'INVALID',
                self::whyNot($added),
            ),
            $added instanceof PlaceAlreadyThere => self::refused(
                ['input'],
                'ALREADY_THERE',
                'This place is followed already.',
            ),
            $added instanceof TooManyPlaces => self::refused(
                ['input'],
                'TOO_MANY',
                sprintf('At most %d places can be followed: remove one first.', TooManyPlaces::MOST),
            ),
            $added instanceof BrokenPipe => throw new RuntimeException(
                'The place could not be added',
                0,
                $added->exception,
            ),
        };
    }

    private static function whyNot(InvalidValue $value): string
    {
        return match ($value->what) {
            'name' => 'A name is 1 to 100 characters.',
            'region' => 'A region is at most 200 characters.',
            'coordinates' => 'These are no coordinates.',
            default => 'This is no time zone.',
        };
    }

    /**
     * The places after one was changed, or why it was not.
     *
     * @return array<string, mixed>
     */
    private function changed(object $result): array
    {
        if ($result instanceof BrokenPipe) {
            throw new RuntimeException('The places could not be changed', 0, $result->exception);
        }

        return [
            'places' => $this->weather(new WeatherQuery()),
            'userErrors' => $result instanceof NoSuchPlace
                ? [['path' => ['id'], 'code' => 'NOT_FOUND', 'message' => 'This place is not followed.']]
                : [],
        ];
    }

    /**
     * @param list<string> $path
     * @return array<string, mixed>
     */
    private static function refused(array $path, string $code, string $message): array
    {
        return ['place' => null, 'userErrors' => [['path' => $path, 'code' => $code, 'message' => $message]]];
    }

    /** @return array<string, mixed> */
    private static function place(PlaceWeather $weather): array
    {
        $place = $weather->place;
        $forecast = $weather->kept->forecast;
        $hours = array_map(self::hour(...), $forecast->hours ?? []);

        return [
            'id' => $place->id->asString(),
            'name' => $place->name->asString(),
            'region' => $place->region,
            'latitude' => $place->coordinates->latitude,
            'longitude' => $place->coordinates->longitude,
            'timeZone' => $place->timeZone->asString(),
            'updatedAt' => self::time($weather->kept->fetchedAt),
            'failing' => $weather->kept->isFailing(),
            'current' => $forecast === null ? null : self::current($forecast->now),
            // called by GraphQL with the field's arguments
            'hours' => static fn (mixed $root, array $args): array => array_slice(
                $hours,
                0,
                max(0, min(48, is_int($args['first'] ?? null) ? $args['first'] : 48)),
            ),
            'days' => array_map(self::day(...), $forecast->days ?? []),
        ];
    }

    /** @return array<string, mixed> */
    private static function current(Now $now): array
    {
        return [
            'at' => self::time($now->at),
            'temperatureCelsius' => $now->temperature,
            'feelsLikeCelsius' => $now->feelsLike,
            'sky' => $now->sky->value,
            'daylight' => $now->daylight,
            'wind' => self::wind($now->wind),
        ];
    }

    /** @return array<string, mixed> */
    private static function hour(HourAhead $hour): array
    {
        return [
            'startsAt' => self::time($hour->startsAt),
            'temperatureCelsius' => $hour->temperature,
            'sky' => $hour->sky->value,
            'daylight' => $hour->daylight,
            'precipitationChancePercent' => $hour->precipitationChance,
            'precipitationMillimeters' => $hour->precipitation,
            'wind' => self::wind($hour->wind),
        ];
    }

    /** @return array<string, mixed> */
    private static function day(DayAhead $day): array
    {
        return [
            'day' => $day->day->asString(),
            'highCelsius' => $day->high,
            'lowCelsius' => $day->low,
            'sky' => $day->sky->value,
            'precipitationChancePercent' => $day->precipitationChance,
            'precipitationMillimeters' => $day->precipitation,
            'gustsMetersPerSecond' => $day->gusts,
            'uvIndex' => $day->uvIndex,
            'sunriseAt' => self::time($day->sunrise),
            'sunsetAt' => self::time($day->sunset),
        ];
    }

    /** @return array<string, mixed> */
    private static function wind(Wind $wind): array
    {
        return [
            'metersPerSecond' => $wind->speed,
            'gustsMetersPerSecond' => $wind->gusts,
            'directionDegrees' => $wind->direction,
        ];
    }

    /** @return array<string, mixed> */
    private static function found(FoundPlace $place): array
    {
        return [
            'name' => $place->name->asString(),
            'region' => $place->region,
            'latitude' => $place->coordinates->latitude,
            'longitude' => $place->coordinates->longitude,
            'timeZone' => $place->timeZone->asString(),
        ];
    }

    private static function time(?DateTimeImmutable $time): ?string
    {
        return $time?->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
    }

    /** @param array<array-key, mixed> $args */
    private static function text(array $args, string $name): string
    {
        return is_string($args[$name] ?? null) ? $args[$name] : '';
    }

    /** @param array<array-key, mixed> $args */
    private static function number(array $args, string $name): float
    {
        $value = $args[$name] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : 0.0;
    }
}
