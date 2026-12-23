<?php

declare(strict_types=1);

namespace App\Infrastructure;

use DateTimeImmutable;
use RuntimeException;

/**
 * Values read out of decoded JSON. What must be there and is not, or is something else, throws: whoever reads
 * a document catches it once and says the document is not one.
 */
final readonly class Json
{
    /** @param array<array-key, mixed> $values */
    private function __construct(private array $values)
    {
    }

    public static function object(mixed $json): self
    {
        return new self(is_array($json) ? $json : throw new RuntimeException('Not a JSON object'));
    }

    public function in(string $name): self
    {
        return self::object($this->values[$name] ?? null);
    }

    /** @return list<self> */
    public function list(string $name): array
    {
        return array_map(self::object(...), array_values($this->in($name)->values));
    }

    /**
     * Columns of values made into rows: `{a: [1, 2], b: [3, 4]}` into `{a: 1, b: 3}`, `{a: 2, b: 4}`.
     *
     * @return list<self>
     */
    public function rows(string $count): array
    {
        $rows = [];
        foreach (array_keys($this->in($count)->values) as $i) {
            $rows[] = new self(array_map(
                static fn (mixed $column): mixed => is_array($column) ? $column[$i] ?? null : null,
                $this->values,
            ));
        }

        return $rows;
    }

    public function has(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function text(string $name): string
    {
        $value = $this->values[$name] ?? null;

        return is_string($value) ? $value : throw new RuntimeException("$name is no text");
    }

    public function number(string $name): float
    {
        return $this->numberOrNull($name) ?? throw new RuntimeException("$name is no number");
    }

    public function numberOrNull(string $name): ?float
    {
        $value = $this->values[$name] ?? null;

        return is_int($value) || is_float($value) ? (float) $value : null;
    }

    public function int(string $name): int
    {
        return (int) round($this->number($name));
    }

    public function intOrNull(string $name): ?int
    {
        $value = $this->numberOrNull($name);

        return $value === null ? null : (int) round($value);
    }

    /** From Unix time in seconds. */
    public function time(string $name): DateTimeImmutable
    {
        return DateTimeImmutable::createFromTimestamp($this->int($name));
    }
}
