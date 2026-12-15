<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Yasta\Domain\Confirmation\Reason;
use Yasta\Domain\DailyClose\ExceptionMessage;
use Yasta\Domain\Money\Centavos;

final class ExceptionMessageTest extends TestCase
{
    public function testCancelledTicketSentence(): void
    {
        self::assertSame(
            'Llegó un pago de $45.00 para el cobro 0001001, que ya estaba cancelado.',
            ExceptionMessage::for(Reason::CancelledTicket, Centavos::fromInt(4500), '0001001'),
        );
    }

    public function testEveryReasonHasASentenceAndMissingRefIsHandled(): void
    {
        foreach (Reason::cases() as $reason) {
            $m = ExceptionMessage::for($reason, Centavos::fromInt(100), null);
            self::assertStringContainsString('$1.00', $m);
            self::assertStringContainsString('sin referencia', $m);
        }
    }
}
