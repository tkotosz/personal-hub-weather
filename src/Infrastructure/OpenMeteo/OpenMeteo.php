<?php

declare(strict_types=1);

namespace App\Infrastructure\OpenMeteo;

use App\Domain\Coordinates;
use App\Domain\Forecast;
use App\Domain\FoundPlace;
use App\Domain\PlaceName;
use App\Domain\SourceUnavailable;
use App\Domain\TimeZone;
use App\Domain\WeatherSource;
use App\Infrastructure\Json;
use JsonException;
use RuntimeException;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Open-Meteo (https://open-meteo.com/en/docs and .../docs/geocoding-api, read 2026-12-23): free for private use
 * up to 10,000 calls a day, without a key; the data is under CC BY 4.0. Times are asked for as Unix time, so no
 * clock change makes one ambiguous. Give it an HTTP client without a logger: the addresses hold the places.
 */
final readonly class OpenMeteo implements WeatherSource
{
    private const string FORECAST = 'https://api.open-meteo.com/v1/forecast';
    private const string SEARCH = 'https://geocoding-api.open-meteo.com/v1/search';
    private const int DAYS = 7;
    /** Two days of hours, and one more, as the last forecast is up to an hour old when it is read. */
    private const int HOURS = 49;
    private const string NOW = 'temperature_2m,apparent_temperature,weather_code,is_day,wind_speed_10m,'
        . 'wind_direction_10m,wind_gusts_10m';
    private const string HOURLY = 'temperature_2m,weather_code,is_day,precipitation_probability,precipitation,'
        . 'wind_speed_10m,wind_direction_10m,wind_gusts_10m';
    private const string DAILY = 'weather_code,temperature_2m_max,temperature_2m_min,precipitation_probability_max,'
        . 'precipitation_sum,wind_gusts_10m_max,uv_index_max,sunrise,sunset';

    public function __construct(private HttpClientInterface $http)
    {
    }

    public function forecast(Coordinates $at, TimeZone $timeZone): Forecast|SourceUnavailable
    {
        $answer = $this->ask(self::FORECAST, [
            'latitude' => sprintf('%.2F', $at->latitude),
            'longitude' => sprintf('%.2F', $at->longitude),
            'timezone' => $timeZone->asString(),
            'timeformat' => 'unixtime',
            'wind_speed_unit' => 'ms',
            'forecast_days' => self::DAYS,
            'forecast_hours' => self::HOURS,
            'current' => self::NOW,
            'hourly' => self::HOURLY,
            'daily' => self::DAILY,
        ]);
        if ($answer instanceof SourceUnavailable) {
            return $answer;
        }
        try {
            return ForecastAnswer::read($answer, $timeZone);
        } catch (RuntimeException) {
            return new SourceUnavailable('Open-Meteo answered something that is no forecast');
        }
    }

    public function placesNamed(PlaceName $name): array|SourceUnavailable
    {
        $answer = $this->ask(self::SEARCH, ['name' => $name->asString(), 'count' => 10, 'language' => 'en']);
        if ($answer instanceof SourceUnavailable) {
            return $answer;
        }
        try {
            // nothing found is an answer without results
            $results = $answer->has('results') ? $answer->list('results') : [];

            return array_values(array_filter(
                array_map(self::place(...), $results),
                static fn (?FoundPlace $place): bool => $place !== null,
            ));
        } catch (RuntimeException) {
            return new SourceUnavailable('Open-Meteo answered something that is no list of places');
        }
    }

    /** @return FoundPlace|null null for one that could not be kept (it has no time zone) */
    private static function place(Json $result): ?FoundPlace
    {
        $name = PlaceName::from($result->text('name'));
        $coordinates = Coordinates::from($result->number('latitude'), $result->number('longitude'));
        $timeZone = TimeZone::from($result->has('timezone') ? $result->text('timezone') : '');
        $region = [];
        foreach (['admin1', 'country'] as $part) {
            if ($result->has($part)) {
                $region[] = $result->text($part);
            }
        }

        return $name instanceof PlaceName && $coordinates instanceof Coordinates && $timeZone instanceof TimeZone
            ? new FoundPlace($name, implode(', ', $region), $coordinates, $timeZone)
            : null;
    }

    /** @param array<string, string|int> $query */
    private function ask(string $address, array $query): Json|SourceUnavailable
    {
        try {
            $response = $this->http->request('GET', $address, [
                'query' => $query,
                'headers' => ['Accept' => 'application/json'],
                'timeout' => 5,
                'max_duration' => 10,
            ]);
            $status = $response->getStatusCode();
            $body = $response->getContent(false);
        } catch (ExceptionInterface) {
            return new SourceUnavailable('Open-Meteo did not answer');
        }
        if ($status !== 200) {
            return new SourceUnavailable("Open-Meteo answered HTTP $status");
        }
        try {
            return Json::object(json_decode($body, true, 32, JSON_THROW_ON_ERROR));
        } catch (JsonException | RuntimeException) {
            return new SourceUnavailable('Open-Meteo answered something that is no JSON object');
        }
    }
}
