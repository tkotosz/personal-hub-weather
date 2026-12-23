<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** What a place is called: 1 to 100 characters. */
final readonly class PlaceName
{
    public const int MAX = 100;

    #[NoThrow]
    private function __construct(private string $name)
    {
    }

    #[NoThrow]
    public static function from(string $name): self|InvalidValue
    {
        $name = trim($name);

        return $name !== '' && mb_strlen($name) <= self::MAX ? new self($name) : new InvalidValue('name');
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->name;
    }

    /** The same name, however it is capitalized. */
    #[NoThrow]
    public function equals(self $other): bool
    {
        return mb_strtolower($this->name) === mb_strtolower($other->name);
    }
}
