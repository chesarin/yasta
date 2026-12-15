<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\QrCode;
use Yasta\Domain\Ticket\Ticket;
use Yasta\Domain\Ticket\TicketLine;

final class TicketTest extends TestCase
{
    private function ticket(): Ticket
    {
        return Ticket::draft('t', 's', 'd', 'c', 'Ana', 'k', [TicketLine::create('p', 'Americano', Centavos::fromInt(4500), 2)], new DateTimeImmutable('2026-11-23T20:00:00Z'));
    }

    private function code(CounterMessage $expected, callable $fn): void
    {
        try {
            $fn();
            self::fail('Expected ' . $expected->value);
        } catch (CounterException $e) {
            self::assertSame($expected, $e->error);
        }
    }

    public function testLineMath(): void
    {
        $line = TicketLine::create('p', 'Americano', Centavos::fromInt(4500), 3);
        self::assertSame(13500, $line->lineTotal()->value());
        $this->code(CounterMessage::EmptyTicket, fn() => TicketLine::create('p', 'x', Centavos::fromInt(100), 0));
    }

    public function testDraftNeedsLinesAndPositiveTotal(): void
    {
        $now = new DateTimeImmutable('2026-11-23T20:00:00Z');
        $this->code(CounterMessage::EmptyTicket, fn() => Ticket::draft('t', 's', 'd', 'c', 'Ana', 'k', [], $now));
        $this->code(CounterMessage::EmptyTicket, fn() => Ticket::draft('t', 's', 'd', 'c', 'Ana', 'k', [TicketLine::create('p', 'Free', Centavos::fromInt(0), 1)], $now));
    }

    public function testConfirmOnlyOnceAndOnlyOnOpenDay(): void
    {
        $now = new DateTimeImmutable('2026-11-23T20:05:00Z');
        $this->code(CounterMessage::DayClosed, fn() => $this->ticket()->confirm('tx', $now, false));

        $confirmed = $this->ticket()->confirm('tx', $now, true);
        self::assertSame('confirmed', $confirmed->status->value);
        self::assertSame('tx', $confirmed->confirmedTransactionId);
        self::assertEquals($now, $confirmed->confirmedAt);
        $this->code(CounterMessage::TicketNotAwaiting, fn() => $confirmed->confirm('tx2', $now, true));
    }

    public function testCancelRules(): void
    {
        $now = new DateTimeImmutable('2026-11-23T20:05:00Z');
        $cancelled = $this->ticket()->cancel($now, true);
        self::assertSame('cancelled', $cancelled->status->value);
        $this->code(CounterMessage::TicketNotAwaiting, fn() => $cancelled->confirm('tx', $now, true));
        $this->code(CounterMessage::TicketAlreadyConfirmed, fn() => $this->ticket()->confirm('tx', $now, true)->cancel($now, true));
        $this->code(CounterMessage::DayClosed, fn() => $this->ticket()->cancel($now, false));
    }

    public function testSameRequestComparesCashierAndMergedQuantities(): void
    {
        $t = $this->ticket();
        self::assertTrue($t->sameRequest('c', ['p' => 2]));
        self::assertFalse($t->sameRequest('c', ['p' => 3]));
        self::assertFalse($t->sameRequest('other', ['p' => 2]));
        self::assertFalse($t->sameRequest('c', ['p' => 2, 'q' => 1]));
    }

    public function testPaymentAttemptRules(): void
    {
        $now = new DateTimeImmutable('2026-11-23T20:00:00Z');
        $a = PaymentAttempt::issue('a', 't', new QrCode('qr', '{}'), '0001234', Centavos::fromInt(100), $now);
        self::assertEquals($now->modify('+600 seconds'), $a->expiresAt);
        self::assertFalse($a->isExpired($now->modify('+599 seconds')));
        self::assertTrue($a->isExpired($now->modify('+600 seconds')));
        $this->expectException(\InvalidArgumentException::class);
        PaymentAttempt::issue('a', 't', new QrCode('qr', '{}'), '12345678', Centavos::fromInt(100), $now);
    }
}
