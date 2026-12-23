<?php

declare(strict_types=1);

namespace App\Domain;

use Tkotosz\NoThrow\NoThrow;

/** A place's identity: a UUID, given by the store (`Places::nextId()`). */
final readonly class PlaceId
{
    #[NoThrow]
    private function __construct(private string $id)
    {
    }

    #[NoThrow]
    public static function from(string $id): self|InvalidValue
    {
        $id = strtolower($id);
        $parts = array_map(strlen(...), explode('-', $id));

        return $parts === [8, 4, 4, 4, 12] && strspn($id, '0123456789abcdef-') === 36
            ? new self($id)
            : new InvalidValue('id');
    }

    #[NoThrow]
    public function asString(): string
    {
        return $this->id;
    }

    #[NoThrow]
    public function equals(self $other): bool
    {
        return $this->id === $other->id;
    }
}
