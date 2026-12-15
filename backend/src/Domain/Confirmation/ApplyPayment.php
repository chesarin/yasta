<?php

declare(strict_types=1);

namespace Yasta\Domain\Confirmation;

use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\Ticket;
use Yasta\Domain\Ticket\TicketStatus;

/**
 * Decides what a payment report means. Duplicate webhook ids and transaction ids are handled
 * before this runs, because they write nothing at all.
 */
final class ApplyPayment
{
    public function decide(PaymentReport $report, ?PaymentAttempt $attempt, ?Ticket $ticket, bool $dayOpen): Decision
    {
        $amount = $report->amount ?? Centavos::fromInt(0);

        if (null === $attempt || null === $ticket) {
            return $this->exception(Reason::UnknownTicket, null, $amount);
        }
        if (null !== $report->metadataTicketId && $report->metadataTicketId !== $attempt->ticketId) {
            return $this->exception(Reason::UnknownTicket, null, $amount);
        }
        if ($report->hasFeeOrTip) {
            return $this->exception(Reason::FeeOrTip, $ticket->id, $amount);
        }
        if (null === $report->amount || !$report->amount->equals($attempt->amount)) {
            return $this->exception(Reason::AmountMismatch, $ticket->id, $amount);
        }

        return match ($ticket->status) {
            TicketStatus::Confirmed => $this->exception(Reason::AlreadyConfirmed, $ticket->id, $amount),
            TicketStatus::Cancelled => $this->exception(Reason::CancelledTicket, $ticket->id, $amount),
            TicketStatus::AwaitingPayment => $dayOpen
                ? new Decision(Outcome::Applied, null, $ticket->id, $amount)
                : $this->exception(Reason::DayClosed, $ticket->id, $amount),
        };
    }

    private function exception(Reason $reason, ?string $ticketId, Centavos $amount): Decision
    {
        return new Decision(Outcome::Exception, $reason, $ticketId, $amount);
    }
}
