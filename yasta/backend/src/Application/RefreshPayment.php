<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\PaymentGateway;
use Yasta\Application\Port\PaymentLedger;
use Yasta\Application\Port\TicketStore;
use Yasta\Domain\Clock;
use Yasta\Domain\Confirmation\PaymentReport;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\Ticket;
use Yasta\Domain\Ticket\TicketStatus;

/** Cashier fallback: ask Pey about every QR of the ticket and apply what was paid with the webhook's rules. */
final readonly class RefreshPayment
{
    public function __construct(
        private TicketStore $tickets,
        private PaymentGateway $gateway,
        private PaymentLedger $ledger,
        private Clock $clock,
    ) {}

    public function __invoke(string $ticketId): Ticket
    {
        $ticket = $this->load($ticketId);
        if (TicketStatus::AwaitingPayment !== $ticket->status) {
            return $ticket;
        }

        $lookupFailed = false;
        foreach ($this->tickets->attempts($ticketId) as $attempt) {
            try {
                $paid = $this->gateway->paidTransactions($attempt->codiQrId);
            } catch (PaymentGatewayException) {
                $lookupFailed = true; // includes a 404 for that QR; it never cancels the ticket
                continue;
            }
            foreach ($paid as $tx) {
                $this->ledger->apply(new PaymentReport(
                    null,
                    $tx->id,
                    $attempt->codiQrId,
                    $attempt->numRef,
                    'MXN' === $tx->currency ? $tx->amount : null,
                    $attempt->ticketId,
                    $this->clock->now(),
                    $tx->hasFeeOrTip || 'MXN' !== $tx->currency,
                ));
            }
        }

        $fresh = $this->load($ticketId);
        if ($lookupFailed && TicketStatus::AwaitingPayment === $fresh->status) {
            throw new CounterException(CounterMessage::PaymentCheckFailed);
        }

        return $fresh;
    }

    private function load(string $ticketId): Ticket
    {
        return $this->tickets->find($ticketId) ?? throw new CounterException(CounterMessage::NotFound);
    }
}
