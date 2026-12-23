<?php

declare(strict_types=1);

namespace App\Tests\Contract;

use App\Domain\Forecasts;
use App\Domain\KeptForecast;
use App\Domain\Place;
use App\Domain\PlaceAlreadyThere;
use App\Domain\Places;
use App\Infrastructure\InMemory\InMemoryForecasts;
use App\Infrastructure\InMemory\InMemoryPlaces;
use App\Infrastructure\Postgres\PostgresForecasts;
use App\Infrastructure\Postgres\PostgresPlaces;
use App\Infrastructure\SystemClock;
use App\Tests\Support\Made;
use App\Tests\Support\PostgresSchema;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Safe\DateTimeImmutable;

/** The same cases for the places and their forecasts, in memory and in PostgreSQL. */
final class PlacesTest extends TestCase
{
    private static ?PostgresSchema $schema = null;

    protected function tearDown(): void
    {
        self::$schema?->drop();
        self::$schema = null;
    }

    /** @return iterable<string, array{Closure(): array{Places, Forecasts}}> */
    public static function stores(): iterable
    {
        yield 'in memory' => [static function (): array {
            $places = new InMemoryPlaces();

            return [$places, new InMemoryForecasts($places)];
        }];
        yield 'PostgreSQL' => [static function (): array {
            self::$schema = PostgresSchema::create();

            return [
                new PostgresPlaces(self::$schema->pdo, new SystemClock()),
                new PostgresForecasts(self::$schema->pdo),
            ];
        }];
    }

    /** @param Closure(): array{Places, Forecasts} $stores */
    #[DataProvider('stores')]
    public function testThePlacesKeepTheirOrder(Closure $stores): void
    {
        [$places] = $stores();
        [$a, $b, $c] = [
            Made::place(1, 'A', -10.55, 'Asia/Tokyo'),
            Made::place(2, 'B', 11),
            Made::place(3, 'C', 12),
        ];
        self::assertSame([], $places->all());
        foreach ([$a, $b, $c] as $place) {
            self::assertSame($place, $places->add($place));
        }
        self::assertEquals([$a, $b, $c], $places->all());

        self::assertTrue($places->putFirst($c->id));
        self::assertTrue($places->putFirst($b->id));
        self::assertEquals([$b, $c, $a], $places->all());

        self::assertTrue($places->remove($c->id));
        self::assertEquals([$b, $a], $places->all());

        $places->add($c);
        self::assertEquals([$b, $a, $c], $places->all(), 'added again, it comes last');
    }

    /** @param Closure(): array{Places, Forecasts} $stores */
    #[DataProvider('stores')]
    public function testAPlaceIsThereOnce(Closure $stores): void
    {
        [$places] = $stores();
        $places->add(Made::place(1));

        self::assertInstanceOf(PlaceAlreadyThere::class, $places->add(Made::place(2, 'Another name')));
        self::assertCount(1, $places->all());
        self::assertFalse($places->putFirst(Made::id(2)));
        self::assertFalse($places->remove(Made::id(2)));
        self::assertFalse($places->nextId()->equals($places->nextId()));
    }

    /** @param Closure(): array{Places, Forecasts} $stores */
    #[DataProvider('stores')]
    public function testAForecastComesBackAsItWas(Closure $stores): void
    {
        [$places, $forecasts] = $stores();
        $place = Made::place(1);
        $places->add($place);
        $at = new DateTimeImmutable('2026-12-16T08:00:00.123456Z');
        self::assertEquals(KeptForecast::none(), $forecasts->of($place->id));

        $failed = KeptForecast::none()->failed($at);
        $forecasts->keep($place->id, $failed);
        self::assertEquals($failed, $forecasts->of($place->id));
        self::assertTrue($forecasts->of($place->id)->isFailing());

        $fetched = KeptForecast::fetched(Made::forecast('2026-12-16 08:00', 2, '2026-12-16', 2), $at);
        $forecasts->keep($place->id, $fetched);
        self::assertEquals($fetched, $forecasts->of($place->id));
        self::assertFalse($forecasts->of($place->id)->isFailing());

        $older = $fetched->failed($at->modify('+1 hour'));
        $forecasts->keep($place->id, $older);
        self::assertEquals($older, $forecasts->of($place->id));
    }

    /** @param Closure(): array{Places, Forecasts} $stores */
    #[DataProvider('stores')]
    public function testAForecastGoesWithItsPlace(Closure $stores): void
    {
        [$places, $forecasts] = $stores();
        $place = Made::place(1);
        $kept = KeptForecast::none()->failed(new DateTimeImmutable('2026-12-16T08:00:00Z'));

        $forecasts->keep($place->id, $kept);
        self::assertEquals(KeptForecast::none(), $forecasts->of($place->id), 'no place, no forecast');

        $places->add($place);
        $forecasts->keep($place->id, $kept);
        $places->remove($place->id);
        self::assertEquals([], array_filter($places->all(), static fn (Place $p): bool => $p->id->equals($place->id)));
        self::assertEquals(KeptForecast::none(), $forecasts->of($place->id));
    }
}
