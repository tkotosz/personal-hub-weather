<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure;

use App\Domain\Coordinates;
use App\Domain\Forecast;
use App\Domain\FoundPlace;
use App\Domain\PlaceName;
use App\Domain\Sky;
use App\Domain\SourceUnavailable;
use App\Domain\TimeZone;
use App\Infrastructure\OpenMeteo\OpenMeteo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

use function Safe\json_encode;

/** The client on answers shaped like Open-Meteo's, their values made up. */
final class OpenMeteoTest extends TestCase
{
    public function testAForecast(): void
    {
        $asked = [];
        $http = new MockHttpClient(static function (string $method, string $url) use (&$asked): MockResponse {
            $asked[] = $url;

            return new MockResponse(json_encode(self::answer()));
        });

        $forecast = self::forecast($http);

        self::assertInstanceOf(Forecast::class, $forecast);
        self::assertCount(1, $asked);
        self::assertStringContainsString('latitude=10.12&longitude=20.99&', $asked[0], 'the place is rounded');
        self::assertStringContainsString('timeformat=unixtime', $asked[0]);
        self::assertStringContainsString('wind_speed_unit=ms', $asked[0]);
        self::assertSame(4.6, $forecast->now->temperature);
        self::assertSame(2.0, $forecast->now->feelsLike, 'a whole number is one too');
        self::assertSame(Sky::Overcast, $forecast->now->sky);
        self::assertFalse($forecast->now->daylight);
        self::assertSame([1.2, 2.8, 325], [
            $forecast->now->wind->speed,
            $forecast->now->wind->gusts,
            $forecast->now->wind->direction,
        ]);
        self::assertCount(2, $forecast->hours);
        self::assertSame(1798063200, $forecast->hours[1]->startsAt->getTimestamp());
        self::assertSame(Sky::Rain, $forecast->hours[1]->sky);
        self::assertSame([20, null], [
            $forecast->hours[0]->precipitationChance,
            $forecast->hours[1]->precipitationChance,
        ]);
        self::assertSame('2026-12-24', $forecast->days[1]->day->asString(), 'the day at the place, not in UTC');
        self::assertSame([6.1, 3.2, 1.7], [
            $forecast->days[1]->high,
            $forecast->days[1]->low,
            $forecast->days[1]->precipitation,
        ]);
        self::assertSame(1798007372, $forecast->days[0]->sunrise?->getTimestamp());
        self::assertNull($forecast->days[1]->sunrise, 'the sun does not rise');
    }

    /** @return iterable<string, array{MockResponse}> */
    public static function noForecasts(): iterable
    {
        yield 'an error' => [new MockResponse('{"error":true,"reason":"Too many requests"}', ['http_code' => 429])];
        yield 'no JSON' => [new MockResponse('<html>')];
        yield 'something else' => [new MockResponse('{"current":{"time":1798060500}}')];
        yield 'nobody there' => [new MockResponse('', ['error' => 'host unreachable'])];
        $answer = self::answer();
        unset($answer['daily']);
        yield 'half of it' => [new MockResponse(json_encode($answer))];
    }

    #[DataProvider('noForecasts')]
    public function testNoForecast(MockResponse $response): void
    {
        self::assertInstanceOf(SourceUnavailable::class, self::forecast(new MockHttpClient($response)));
    }

    public function testPlacesByName(): void
    {
        $http = new MockHttpClient(new MockResponse(json_encode(['results' => [
            [
                'name' => 'Riverton', 'latitude' => 10.12345, 'longitude' => 20.98765,
                'timezone' => 'Europe/Paris', 'admin1' => 'Westland', 'country' => 'Nowhere',
            ],
            ['name' => 'Riverton Bay', 'latitude' => 11, 'longitude' => 21, 'timezone' => 'UTC', 'country' => 'Land'],
            ['name' => 'Riverton Rock', 'latitude' => 12.0, 'longitude' => 22.0],
        ]])));

        $found = self::places($http);

        self::assertIsArray($found);
        self::assertSame(['Westland, Nowhere', 'Land'], array_map(
            static fn (FoundPlace $place): string => $place->region,
            $found,
        ), 'one without a time zone is left out');
        self::assertSame(10.12, $found[0]->coordinates->latitude);
    }

    public function testNoPlaces(): void
    {
        self::assertSame([], self::places(new MockHttpClient(new MockResponse('{"generationtime_ms":0.04}'))));
        self::assertInstanceOf(
            SourceUnavailable::class,
            self::places(new MockHttpClient(new MockResponse('{"results":[{"id":1}]}'))),
        );
    }

    private static function forecast(MockHttpClient $http): Forecast|SourceUnavailable
    {
        $at = Coordinates::from(10.12345, 20.98765);
        $timeZone = TimeZone::from('Europe/Paris');
        self::assertInstanceOf(Coordinates::class, $at);
        self::assertInstanceOf(TimeZone::class, $timeZone);

        return new OpenMeteo($http)->forecast($at, $timeZone);
    }

    /** @return list<FoundPlace>|SourceUnavailable */
    private static function places(MockHttpClient $http): array|SourceUnavailable
    {
        $name = PlaceName::from('Riverton');
        self::assertInstanceOf(PlaceName::class, $name);

        return new OpenMeteo($http)->placesNamed($name);
    }

    /** @return array<string, array<string, mixed>> */
    private static function answer(): array
    {
        return [
            'current' => [
                'time' => 1798060500, 'interval' => 900, 'temperature_2m' => 4.6, 'apparent_temperature' => 2,
                'weather_code' => 3, 'is_day' => 0, 'wind_speed_10m' => 1.2, 'wind_direction_10m' => 325,
                'wind_gusts_10m' => 2.8,
            ],
            'hourly' => [
                'time' => [1798059600, 1798063200], 'temperature_2m' => [4.7, 4.6], 'weather_code' => [0, 61],
                'is_day' => [0, 0], 'precipitation_probability' => [20, null], 'precipitation' => [0.0, 0.4],
                'wind_speed_10m' => [1.4, 0.7], 'wind_direction_10m' => [328, 314], 'wind_gusts_10m' => [2.9, 2.7],
            ],
            'daily' => [
                'time' => [1797980400, 1798066800], 'weather_code' => [3, 53], 'temperature_2m_max' => [8.1, 6.1],
                'temperature_2m_min' => [4.2, 3.2], 'precipitation_probability_max' => [59, 100],
                'precipitation_sum' => [0.0, 1.7], 'wind_gusts_10m_max' => [8.2, 8.1], 'uv_index_max' => [1.25, null],
                'sunrise' => [1798007372, 0], 'sunset' => [1798037771, 0],
            ],
        ];
    }
}
