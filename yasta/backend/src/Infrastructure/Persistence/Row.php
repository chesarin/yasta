<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use DateTimeImmutable;
use UnexpectedValueException;

/** One database row with typed accessors, so SQL results never leak as `mixed`. */
final readonly class Row
{
    /** @param array<mixed> $data */
    public function __construct(private array $data) {}

    public function string(string $column): string
    {
        $v = $this->data[$column] ?? null;

        return is_string($v) ? $v : throw new UnexpectedValueException("Column {$column} is not a string.");
    }

    public function nullableString(string $column): ?string
    {
        $v = $this->data[$column] ?? null;

        return null === $v ? null : $this->string($column);
    }

    public function int(string $column): int
    {
        $v = $this->data[$column] ?? null;
        if (is_string($v) && 1 === preg_match('/^-?\d+$/', $v)) {
            return (int) $v;
        }

        return is_int($v) ? $v : throw new UnexpectedValueException("Column {$column} is not an integer.");
    }

    public function time(string $column): DateTimeImmutable
    {
        return new DateTimeImmutable($this->string($column));
    }

    public function nullableTime(string $column): ?DateTimeImmutable
    {
        $v = $this->nullableString($column);

        return null === $v ? null : new DateTimeImmutable($v);
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $out = [];
        foreach ($this->data as $k => $v) {
            $out[(string) $k] = $v;
        }

        return $out;
    }
}
