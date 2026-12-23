<?php

declare(strict_types=1);

namespace App\Tests;

use App\Domain\Forecasts;
use App\Domain\Places;
use App\Domain\WeatherSource;
use App\Infrastructure\InMemory\InMemoryForecasts;
use App\Infrastructure\InMemory\InMemoryPlaces;
use App\Infrastructure\InMemory\InMemoryWeatherSource;
use App\Tests\Support\TestClock;
use PDO;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Tkotosz\Container\Container;
use Turnout\Kernel;
use Turnout\Trace\Traces;

/**
 * The application's own container (config/services.php, as the kernel boots it) with the in-memory
 * stores in place of PostgreSQL, a source that answers what a test says in place of Open-Meteo, a
 * clock the tests set, and an SQLite database in memory with the service's tables for what reads the
 * database directly (health, metrics): what the application tests (Behat calls `create()` for each
 * scenario, behat.php), the port tests and the end-to-end tests run on.
 */
final class TestContainer
{
    private function __construct()
    {
    }

    /** @param array<string, string|object|null> $services more to put in place (a port test's stand-ins) */
    public static function create(array $services = []): Container
    {
        return self::kernel($services)->container();
    }

    /** @param array<string, string|object|null> $services */
    public static function kernel(array $services = []): Kernel
    {
        $places = new InMemoryPlaces();
        $forecasts = new InMemoryForecasts($places);
        $source = new InMemoryWeatherSource();
        $clock = new TestClock();

        return Kernel::boot(dirname(__DIR__), [
            Places::class => $places,
            Forecasts::class => $forecasts,
            InMemoryWeatherSource::class => $source,
            WeatherSource::class => $source,
            TestClock::class => $clock,
            ClockInterface::class => $clock,
            PDO::class => self::database(),
            // what the service logs, kept out of the tests' output
            LoggerInterface::class => new NullLogger(),
            // no runs kept: a test's failures are its own output
            Traces::class => null,
            ...$services,
        ]);
    }

    /** SQLite in memory with the tables the metrics endpoint reads. */
    public static function database(): PDO
    {
        $pdo = new PDO('sqlite::memory:', options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec('CREATE TABLE places (id TEXT PRIMARY KEY)');
        $pdo->exec('CREATE TABLE forecasts (place_id TEXT PRIMARY KEY, fetched_at TEXT, asked_at TEXT)');

        return $pdo;
    }
}
