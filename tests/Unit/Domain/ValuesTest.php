<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain;

use App\Domain\InvalidValue;
use App\Domain\PlaceId;
use App\Domain\PlaceName;
use App\Domain\Sky;
use App\Domain\TimeZone;
use PHPUnit\Framework\TestCase;

/** The edges of the values. */
final class ValuesTest extends TestCase
{
    public function testAName(): void
    {
        self::assertInstanceOf(PlaceName::class, PlaceName::from(str_repeat('ő', 100)));
        self::assertEquals(new InvalidValue('name'), PlaceName::from(str_repeat('a', 101)));
        self::assertEquals(PlaceName::from('Riverton'), PlaceName::from(' Riverton '));
    }

    public function testAnId(): void
    {
        self::assertInstanceOf(PlaceId::class, PlaceId::from('01A00000-0000-7000-8000-000000000001'));
        self::assertInstanceOf(InvalidValue::class, PlaceId::from('Riverton'));
        self::assertInstanceOf(InvalidValue::class, PlaceId::from('g1a00000-0000-7000-8000-000000000001'));
    }

    public function testATimeZone(): void
    {
        self::assertInstanceOf(TimeZone::class, TimeZone::from('Europe/Paris'));
        self::assertInstanceOf(TimeZone::class, TimeZone::from('Europe/Kiev'), 'an older name');
        self::assertInstanceOf(InvalidValue::class, TimeZone::from('Paris'));
        self::assertInstanceOf(InvalidValue::class, TimeZone::from(''));
    }

    public function testTheSky(): void
    {
        self::assertSame(Sky::Clear, Sky::ofWmoCode(0));
        self::assertSame(Sky::FreezingRain, Sky::ofWmoCode(56));
        self::assertSame(Sky::HeavyRain, Sky::ofWmoCode(82));
        self::assertSame(Sky::Unknown, Sky::ofWmoCode(42));
    }
}
