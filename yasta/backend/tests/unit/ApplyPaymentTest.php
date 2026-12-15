<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Yasta\Domain\Confirmation\ApplyPayment;
use Yasta\Domain\Confirmation\Outcome;
use Yasta\Domain\Confirmation\PaymentReport;
use Yasta\Domain\Confirmation\Reason;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\QrCode;
use Yasta\Domain\Ticket\Ticket;
use Yasta\Domain\Ticket\TicketLine;
use Yasta\Domain\Ticket\TicketStatus;

final class ApplyPaymentTest extends TestCase
{
    private const NOW = '2026-11-23T20:00:00Z';

    private function ticket(TicketStatus $status = TicketStatus::AwaitingPayment): Ticket
    {
        $t = Ticket::draft('t1', 's', 'd', 'c', 'Ana', 'k', [TicketLine::create('p', 'Americano', Centavos::fromInt(4500), 2)], new DateTimeImmutable(self::NOW));

        return match ($status) {
            TicketStatus::Confirmed => $t->confirm('tx-old', new DateTimeImmutable(self::NOW), true),
            TicketStatus::Cancelled => $t->cancel(new DateTimeImmutable(self::NOW), true),
            default => $t,
        };
    }

    private function attempt(): PaymentAttempt
    {
        return PaymentAttempt::issue('a1', 't1', new QrCode('qr1', '{}'), '0001234', Centavos::fromInt(9000), new DateTimeImmutable(self::NOW));
    }

    private function report(?int $amount = 9000, ?string $metaTicket = 't1', string $tx = 'tx-1'): PaymentReport
    {
        return new PaymentReport('wh-1', $tx, 'qr1', '0001234', null === $amount ? null : Centavos::fromInt($amount), $metaTicket, new DateTimeImmutable(self::NOW));
    }

    public function testAppliesToAnAwaitingTicketOnAnOpenDay(): void
    {
        $d = new ApplyPayment()->decide($this->report(), $this->attempt(), $this->ticket(), true);
        self::assertSame(Outcome::Applied, $d->outcome);
        self::assertNull($d->reason);
        self::assertSame('t1', $d->ticketId);
        self::assertTrue($d->confirmsTicket());
    }

    public function testMissingMetadataTicketIdStillMatchesByQr(): void
    {
        $d = new ApplyPayment()->decide($this->report(metaTicket: null), $this->attempt(), $this->ticket(), true);
        self::assertSame(Outcome::Applied, $d->outcome);
    }

    public function testUnknownQr(): void
    {
        $d = new ApplyPayment()->decide($this->report(), null, null, true);
        self::assertSame(Reason::UnknownTicket, $d->reason);
        self::assertNull($d->ticketId);
        self::assertFalse($d->confirmsTicket());
    }

    public function testMetadataTicketMismatchIsUnknownTicket(): void
    {
        $d = new ApplyPayment()->decide($this->report(metaTicket: 'other'), $this->attempt(), $this->ticket(), true);
        self::assertSame(Reason::UnknownTicket, $d->reason);
        self::assertNull($d->ticketId);
    }

    public function testAmountMismatchAndUnparseableAmount(): void
    {
        $d = new ApplyPayment()->decide($this->report(8999), $this->attempt(), $this->ticket(), true);
        self::assertSame(Reason::AmountMismatch, $d->reason);
        self::assertSame('t1', $d->ticketId);
        $d = new ApplyPayment()->decide($this->report(null), $this->attempt(), $this->ticket(), true);
        self::assertSame(Reason::AmountMismatch, $d->reason);
        self::assertSame(0, $d->amount->value());
    }

    public function testAlreadyConfirmedCancelledAndClosedDay(): void
    {
        $apply = new ApplyPayment();
        self::assertSame(Reason::AlreadyConfirmed, $apply->decide($this->report(), $this->attempt(), $this->ticket(TicketStatus::Confirmed), true)->reason);
        self::assertSame(Reason::CancelledTicket, $apply->decide($this->report(), $this->attempt(), $this->ticket(TicketStatus::Cancelled), true)->reason);
        $closed = $apply->decide($this->report(), $this->attempt(), $this->ticket(), false);
        self::assertSame(Reason::DayClosed, $closed->reason);
        self::assertFalse($closed->confirmsTicket());
    }
}
