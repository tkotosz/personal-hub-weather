<?php

declare(strict_types=1);

namespace App\Tests\Unit\Presentation\Cli\Worker;

use App\Domain\Forecasts;
use App\Domain\Places;
use App\Infrastructure\InMemory\InMemoryWeatherSource;
use App\Presentation\Cli\Worker\Schedule;
use App\Tests\Support\Made;
use App\Tests\Support\TestClock;
use App\Tests\TestContainer;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/** When the worker looks for forecasts that are due. */
final class ScheduleTest extends TestCase
{
    public function testItLooksOnceAMinute(): void
    {
        $container = TestContainer::create();
        $schedule = $container->get(Schedule::class);
        $source = $container->get(InMemoryWeatherSource::class);
        $schedule->look();
        $container->get(Places::class)->add(Made::place(1));

        $container->get(TestClock::class)->pass(59);
        $schedule->look();
        self::assertSame(0, $source->asked);

        $container->get(TestClock::class)->pass(1);
        $schedule->look();
        self::assertSame(1, $source->asked);
    }

    public function testALookThatBrokeIsTriedAgainAtOnce(): void
    {
        $forecasts = $this->createMock(Forecasts::class);
        $forecasts->expects($this->exactly(2))->method('of')->willThrowException(new RuntimeException('Down'));
        $container = TestContainer::create([Forecasts::class => $forecasts]);
        $container->get(Places::class)->add(Made::place(1));
        $schedule = $container->get(Schedule::class);

        foreach ([1, 2] as $round) {
            try {
                $schedule->look();
                self::fail("Round $round worked");
            } catch (RuntimeException $exception) {
                self::assertSame('Down', $exception->getMessage());
            }
        }
    }
}
