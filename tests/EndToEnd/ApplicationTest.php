<?php

declare(strict_types=1);

namespace App\Tests\EndToEnd;

use App\Domain\Places;
use App\Infrastructure\InMemory\InMemoryWeatherSource;
use App\Presentation\Cli\Worker\Schedule;
use App\Tests\Support\Made;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use Turnout\Testing\Requests;
use Turnout\Testing\Responses;

/**
 * End to end, a few on purpose: the service booted as `public/index.php` boots it, its middleware
 * included, on the test container's stores.
 */
final class ApplicationTest extends TestCase
{
    public function testTheContractsEndpointsAnswer(): void
    {
        $kernel = TestContainer::kernel();

        $health = $kernel->handle(Requests::get('/health'));
        $metrics = (string) $kernel->handle(Requests::get('/metrics'))->getBody();
        $tools = $kernel->handle(Requests::get('/mcp-tools/admin.graphql'));

        self::assertSame(['status' => 'ok', 'checks' => ['database' => 'ok']], Responses::json($health));
        self::assertStringContainsString("weather_places 0\n", $metrics);
        self::assertStringContainsString("weather_forecasts_failing 0\n", $metrics);
        self::assertStringContainsString('@mcpTool(name: "weather_forecast"', (string) $tools->getBody());
        self::assertNotSame('', $health->getHeaderLine('x-correlation-id'), 'the middleware ran');
    }

    public function testAForecastFetchedByTheWorkerIsReadThroughTheApi(): void
    {
        $kernel = TestContainer::kernel();
        $container = $kernel->container();
        $container->get(Places::class)->add(Made::place(1));
        $source = $container->get(InMemoryWeatherSource::class);
        $source->forecast = Made::forecast('2026-12-16 08:00', 3, '2026-12-16', 2);
        $container->get(Schedule::class)->look();

        $answer = $kernel->handle(Requests::json('/graphql/admin', [
            'query' => '{ weather { name current { temperatureCelsius sky } hours(first: 2) { startsAt } '
                . 'days { day } } }',
        ]));

        self::assertSame(['data' => ['weather' => [
            'name' => 'Riverton',
            'current' => ['temperatureCelsius' => 4.5, 'sky' => 'PARTLY_CLOUDY'],
            'hours' => [['startsAt' => '2026-12-16T08:00:00.000Z'], ['startsAt' => '2026-12-16T09:00:00.000Z']],
            'days' => [['day' => '2026-12-16'], ['day' => '2026-12-17']],
        ]]], Responses::json($answer));
    }
}
