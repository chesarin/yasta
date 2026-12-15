<?php

declare(strict_types=1);

namespace Yasta\Domain\Money;

use InvalidArgumentException;

/** Non-negative money as integer centavos. Never uses floats. */
final readonly class Centavos
{
    private function __construct(private int $value) {}

    public static function fromInt(int $value): self
    {
        if ($value < 0) {
            throw new InvalidArgumentException('Centavos cannot be negative.');
        }

        return new self($value);
    }

    /** Accepts an int of centavos or a decimal-peso string such as "45.50". Floats are rejected. */
    public static function parse(mixed $input): self
    {
        if (is_int($input)) {
            return self::fromInt($input);
        }
        if (!is_string($input) || 1 !== preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $input, $m)) {
            throw new InvalidArgumentException('Amount must be a decimal string with at most two fractional digits.');
        }
        $fraction = str_pad($m[2] ?? '', 2, '0');

        return self::fromInt(((int) $m[1]) * 100 + (int) $fraction);
    }

    public function value(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function add(self $other): self
    {
        return new self($this->value + $other->value);
    }

    public function times(int $quantity): self
    {
        if ($quantity < 0) {
            throw new InvalidArgumentException('Quantity cannot be negative.');
        }

        return new self($this->value * $quantity);
    }

    /** es-MX display, for example "$1,234.05". */
    public function display(): string
    {
        $pesos = intdiv($this->value, 100);
        $cents = $this->value % 100;

        return sprintf('$%s.%02d', number_format($pesos, 0, '.', ','), $cents);
    }
}
