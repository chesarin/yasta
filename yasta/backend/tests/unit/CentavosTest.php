<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Yasta\Domain\Money\Centavos;

final class CentavosTest extends TestCase
{
    public function testRejectsFloats(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Centavos::parse(45.5);
    }

    public function testRejectsMoreThanTwoFractionalDigits(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Centavos::parse('45.001');
    }

    public function testParsesDecimalStringWithoutRounding(): void
    {
        self::assertSame(4550, Centavos::parse('45.5')->value());
        self::assertSame(4500, Centavos::parse('45')->value());
        self::assertSame(1, Centavos::parse('0.01')->value());
    }

    public function testAddsWithoutRounding(): void
    {
        $sum = Centavos::fromInt(1)->add(Centavos::fromInt(2));
        self::assertSame(3, $sum->value());
    }

    public function testMultipliesByWholeQuantity(): void
    {
        self::assertSame(9000, Centavos::fromInt(4500)->times(2)->value());
    }

    public function testDisplaysAsMexicanPesos(): void
    {
        self::assertSame('$48.00', Centavos::fromInt(4800)->display());
        self::assertSame('$1,234.05', Centavos::fromInt(123405)->display());
    }

    public function testRejectsNegativeInput(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Centavos::fromInt(-1);
    }
}
