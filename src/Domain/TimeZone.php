<?php

declare(strict_types=1);

namespace App\Domain;

use DateTimeImmutable;
use DateTimeZone;
use Tkotosz\NoThrow\NoThrow;

/** A place's time zone by its IANA name (`Europe/Paris`): its days begin and end by it. */
final readonly class TimeZone
{
    #[NoThrow]
    private function __construct(private string $name)
    {
    }

    #[NoThrow]
    public static function from(string $name): self|InvalidValue
    {
        // older names too (`Europe/Kiev`): the source may still use one
        return in_array($name, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ? new self($name)
            : new InvalidValue('timeZone');
    }

    /** The day it is there at a time. */
    public function dayAt(DateTimeImmutable $time): Day
    {
        return Day::of($time->setTimezone(new DateTimeZone($this->name)));
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->name;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->name === $other->name;
    }
}
