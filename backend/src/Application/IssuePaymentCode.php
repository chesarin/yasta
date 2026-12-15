<?php

declare(strict_types=1);

namespace Yasta\Application;

use DateTimeImmutable;
use Yasta\Application\Port\Ids;
use Yasta\Application\Port\PaymentGateway;
use Yasta\Application\Port\ShopCatalog;
use Yasta\Application\Port\TicketStore;
use Yasta\Domain\Clock;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\TicketStatus;

/** A new QR for the same awaiting ticket and the same total. Never creates a ticket. */
final readonly class IssuePaymentCode
{
    private const NUM_REF_TRIES = 10;

    public function __construct(
        private ShopCatalog $catalog,
        private TicketStore $tickets,
        private PaymentGateway $gateway,
        private Ids $ids,
        private Clock $clock,
    ) {}

    public function __invoke(string $ticketId, string $idempotencyKey): PaymentAttempt
    {
        $ticket = $this->tickets->find($ticketId) ?? throw new CounterException(CounterMessage::NotFound);
        $replay = $this->tickets->findAttemptByKey($ticketId, $idempotencyKey);
        if (null !== $replay) {
            return $replay;
        }
        if (TicketStatus::AwaitingPayment !== $ticket->status) {
            throw new CounterException(CounterMessage::TicketNotAwaiting);
        }
        if (!$this->tickets->isDayOpen($ticket->businessDayId)) {
            throw new CounterException(CounterMessage::DayClosed);
        }

        $now = $this->clock->now();
        $numRef = $this->freeNumRef($now);
        $concept = mb_substr($this->catalog->shop()->displayName . ' ' . $numRef, 0, 40);
        try {
            $qr = $this->gateway->createQr($ticket->id, $ticket->total, $concept, $numRef);
        } catch (PaymentGatewayException) {
            // The previous QR stays stored and payable.
            throw new CounterException(CounterMessage::PaymentUnavailable);
        }
        $attempt = PaymentAttempt::issue($this->ids->ticketId(), $ticket->id, $qr, $numRef, $ticket->total, $now);
        try {
            $this->tickets->addAttempt($attempt, $idempotencyKey);
        } catch (DuplicateIdempotencyKey) {
            return $this->tickets->findAttemptByKey($ticketId, $idempotencyKey)
                ?? throw new CounterException(CounterMessage::Internal);
        }

        return $attempt;
    }

    private function freeNumRef(DateTimeImmutable $now): string
    {
        for ($i = 0; $i < self::NUM_REF_TRIES; ++$i) {
            $candidate = $this->ids->numRef();
            if (!$this->tickets->numRefInUse($candidate, $now)) {
                return $candidate;
            }
        }

        throw new CounterException(CounterMessage::PaymentUnavailable);
    }
}
