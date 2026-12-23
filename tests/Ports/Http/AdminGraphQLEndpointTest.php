<?php

declare(strict_types=1);

namespace App\Tests\Ports\Http;

use App\Application\AddPlace\AddPlace;
use App\Application\AddPlace\Data\PlaceToAdd;
use App\Application\FindPlaces\Data\FoundPlaces;
use App\Application\FindPlaces\Data\PlaceSearch;
use App\Application\FindPlaces\FindPlaces;
use App\Application\PlaceWeather;
use App\Application\PutPlaceFirst\Data\NowFirst;
use App\Application\PutPlaceFirst\Data\PlaceToPutFirst;
use App\Application\PutPlaceFirst\PutPlaceFirst;
use App\Application\RemovePlace\Data\PlaceToRemove;
use App\Application\RemovePlace\RemovePlace;
use App\Application\ShowWeather\Data\Weather;
use App\Application\ShowWeather\Data\WeatherQuery;
use App\Application\ShowWeather\ShowWeather;
use App\Domain\InvalidValue;
use App\Domain\KeptForecast;
use App\Domain\NoSuchPlace;
use App\Domain\PlaceAlreadyThere;
use App\Domain\SourceUnavailable;
use App\Domain\TooManyPlaces;
use App\Presentation\Http\GraphQL\AdminGraphQLEndpoint;
use App\Tests\Support\Made;
use App\Tests\TestContainer;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Safe\DateTimeImmutable;
use Tkotosz\Container\Container;
use Turnout\Pipeline\BrokenPipe;
use Turnout\Pipeline\DomainError;
use Turnout\Pipeline\NotAccepted;
use Turnout\Pipelines;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;
use Turnout\Testing\StandIn;

/** The GraphQL endpoint on requests, stand-ins in place of its use cases: the translation both ways. */
final class AdminGraphQLEndpointTest extends TestCase
{
    private const string ADD = 'mutation($input: AddWeatherPlaceInput!) { addWeatherPlace(input: $input) '
        . '{ place { name } userErrors { path code } } }';
    private const array INPUT = ['name' => 'Riverton', 'latitude' => 10, 'longitude' => 20.5, 'timeZone' => 'UTC'];

    public function testTheWeather(): void
    {
        $show = StandIn::giving(new Weather([self::weather()]));

        $answer = self::ask('{ weatherPlaces { id name region latitude longitude timeZone updatedAt failing '
            . 'current { at temperatureCelsius feelsLikeCelsius sky daylight '
            . 'wind { metersPerSecond gustsMetersPerSecond directionDegrees } } '
            . 'hours { startsAt temperatureCelsius sky daylight precipitationChancePercent precipitationMillimeters '
            . 'wind { metersPerSecond } } '
            . 'days { day highCelsius lowCelsius sky precipitationChancePercent precipitationMillimeters '
            . 'gustsMetersPerSecond uvIndex sunriseAt sunsetAt } } }', [ShowWeather::class => $show]);

        self::assertEquals(new WeatherQuery(), $show->received());
        self::assertSame(['data' => ['weatherPlaces' => [[
            'id' => '01a00000-0000-7000-8000-000000000001',
            'name' => 'Riverton',
            'region' => 'Westland',
            'latitude' => 10,
            'longitude' => 20,
            'timeZone' => 'UTC',
            'updatedAt' => '2026-12-16T08:05:00.000Z',
            'failing' => false,
            'current' => [
                'at' => '2026-12-16T08:00:00.000Z',
                'temperatureCelsius' => 4.5,
                'feelsLikeCelsius' => 1.9,
                'sky' => 'PARTLY_CLOUDY',
                'daylight' => false,
                'wind' => ['metersPerSecond' => 3, 'gustsMetersPerSecond' => 7.5, 'directionDegrees' => 325],
            ],
            'hours' => [[
                'startsAt' => '2026-12-16T08:00:00.000Z',
                'temperatureCelsius' => 4.5,
                'sky' => 'RAIN',
                'daylight' => true,
                'precipitationChancePercent' => 80,
                'precipitationMillimeters' => 1.2,
                'wind' => ['metersPerSecond' => 3.5],
            ]],
            'days' => [[
                'day' => '2026-12-16',
                'highCelsius' => 8.1,
                'lowCelsius' => -2.4,
                'sky' => 'SNOW',
                'precipitationChancePercent' => 60,
                'precipitationMillimeters' => 3.4,
                'gustsMetersPerSecond' => 12.5,
                'uvIndex' => 1.25,
                'sunriseAt' => '2026-12-16T07:00:00.000Z',
                'sunsetAt' => '2026-12-16T15:00:00.000Z',
            ]],
        ]]]], $answer);
    }

    public function testAPlaceWithoutAForecast(): void
    {
        $show = StandIn::giving(new Weather([new PlaceWeather(Made::place(1), KeptForecast::none())]));

        $answer = self::ask(
            '{ weather(place: "riverton") { updatedAt failing current { sky } hours { sky } days { sky } } }',
            [ShowWeather::class => $show],
        );

        self::assertEquals(new WeatherQuery('riverton'), $show->received());
        self::assertSame(['data' => ['weather' => [
            'updatedAt' => null, 'failing' => false, 'current' => null, 'hours' => [], 'days' => [],
        ]]], $answer);
    }

    public function testNoPlace(): void
    {
        self::assertSame(['data' => ['weather' => null]], self::ask(
            '{ weather { name } }',
            [ShowWeather::class => StandIn::giving(new Weather([]))],
        ));
    }

    public function testPlacesFound(): void
    {
        $find = StandIn::giving(new FoundPlaces([Made::found('Riverton', 'Westland')]));
        $query = '{ findWeatherPlaces(name: "Riverton") '
            . '{ places { name region latitude longitude timeZone } problem } }';

        self::assertSame(['data' => ['findWeatherPlaces' => ['places' => [[
            'name' => 'Riverton', 'region' => 'Westland', 'latitude' => 10, 'longitude' => 20, 'timeZone' => 'UTC',
        ]], 'problem' => null]]], self::ask($query, [FindPlaces::class => $find]));
        self::assertEquals(new PlaceSearch('Riverton'), $find->received());
        self::assertSame(['data' => ['findWeatherPlaces' => ['places' => [], 'problem' => 'No answer']]], self::ask(
            $query,
            [FindPlaces::class => StandIn::giving(new SourceUnavailable('No answer'))],
        ));
    }

    public function testAPlaceAdded(): void
    {
        $add = StandIn::giving(self::weather());

        $answer = self::ask(self::ADD, [AddPlace::class => $add], ['input' => self::INPUT]);

        self::assertEquals(new PlaceToAdd('Riverton', '', 10.0, 20.5, 'UTC'), $add->received());
        self::assertSame(
            ['data' => ['addWeatherPlace' => ['place' => ['name' => 'Riverton'], 'userErrors' => []]]],
            $answer,
        );
    }

    /** @return iterable<string, array{DomainError, list<string>, string}> */
    public static function refusals(): iterable
    {
        yield 'a name' => [new InvalidValue('name'), ['input', 'name'], 'INVALID'];
        yield 'coordinates' => [new InvalidValue('coordinates'), ['input', 'latitude'], 'INVALID'];
        yield 'followed already' => [new PlaceAlreadyThere(), ['input'], 'ALREADY_THERE'];
        yield 'too many' => [new TooManyPlaces(), ['input'], 'TOO_MANY'];
    }

    /** @param list<string> $path */
    #[DataProvider('refusals')]
    public function testAPlaceRefused(DomainError $error, array $path, string $code): void
    {
        self::assertSame(
            ['data' => ['addWeatherPlace' => ['place' => null, 'userErrors' => [['path' => $path, 'code' => $code]]]]],
            self::ask(self::ADD, [AddPlace::class => StandIn::giving($error)], ['input' => self::INPUT]),
        );
    }

    public function testAPlaceRemovedAndOnePutFirst(): void
    {
        $show = StandIn::giving(new Weather([self::weather()]));
        $remove = StandIn::giving(new NoSuchPlace());
        $first = StandIn::giving(new NowFirst());

        self::assertSame(['data' => ['removeWeatherPlace' => [
            'places' => [['name' => 'Riverton']],
            'userErrors' => [['path' => ['id'], 'code' => 'NOT_FOUND']],
        ]]], self::ask(
            'mutation { removeWeatherPlace(id: "a") { places { name } userErrors { path code } } }',
            [RemovePlace::class => $remove, ShowWeather::class => $show],
        ));
        self::assertEquals(new PlaceToRemove('a'), $remove->received());

        self::assertSame(['data' => ['promoteWeatherPlace' => [
            'places' => [['name' => 'Riverton']],
            'userErrors' => [],
        ]]], self::ask(
            'mutation { promoteWeatherPlace(id: "b") { places { name } userErrors { path code } } }',
            [PutPlaceFirst::class => $first, ShowWeather::class => $show],
        ));
        self::assertEquals(new PlaceToPutFirst('b'), $first->received());
    }

    public function testAStoreThatIsDownIsAGraphQLError(): void
    {
        $answer = self::ask('{ weatherPlaces { name } }', [
            ShowWeather::class => StandIn::giving(new BrokenPipe(new RuntimeException('Down'), 'step')),
        ]);

        self::assertArrayHasKey('errors', $answer);
    }

    private static function weather(): PlaceWeather
    {
        return new PlaceWeather(Made::place(1), KeptForecast::fetched(
            Made::forecast('2026-12-16 08:00', 1, '2026-12-16', 1),
            new DateTimeImmutable('2026-12-16T08:05:00Z'),
        ));
    }

    /**
     * @param array<class-string, StandIn> $useCases
     * @param array<string, mixed> $variables
     * @return array<array-key, mixed>
     */
    private static function ask(string $query, array $useCases, array $variables = []): array
    {
        // the resolvers run the use cases through the container's Pipelines: the stand-ins go there
        $container = TestContainer::create([
            Pipelines::class => static fn (Container $c): Pipelines => new Pipelines($c)->with($useCases),
        ]);
        $endpoint = $container->get(Pipelines::class)->resolve(AdminGraphQLEndpoint::class);
        $answer = $endpoint(Requests::json('/graphql/admin', ['query' => $query, 'variables' => $variables]));
        if ($answer instanceof NotAccepted) {
            throw new LogicException('The endpoint did not take the request');
        }
        $json = Responses::json($answer);
        self::assertIsArray($json);

        return $json;
    }
}
