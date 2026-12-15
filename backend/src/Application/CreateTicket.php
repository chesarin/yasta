<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\Ids;
use Yasta\Application\Port\PaymentGateway;
use Yasta\Application\Port\ShopCatalog;
use Yasta\Application\Port\TicketStore;
use Yasta\Domain\Clock;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\Ticket;
use Yasta\Domain\Ticket\TicketLine;

final readonly class CreateTicket
{
    private const NUM_REF_TRIES = 10;

    public function __construct(
        private ShopCatalog $catalog,
        private TicketStore $tickets,
        private PaymentGateway $gateway,
        private Ids $ids,
        private Clock $clock,
    ) {}

    public function __invoke(string $idempotencyKey, CreateTicketRequest $request): CreatedTicket
    {
        $existing = $this->tickets->findByKey($idempotencyKey);
        if (null !== $existing) {
            return $this->replay($existing, $request);
        }

        $cashier = $this->catalog->findActiveCashier($request->cashierId)
            ?? throw new CounterException(CounterMessage::UnknownCashier);
        $lines = [];
        foreach ($request->quantities() as $productId => $quantity) {
            $product = $this->catalog->findActiveProduct($productId)
                ?? throw new CounterException(CounterMessage::UnknownProduct);
            $lines[] = TicketLine::create($product->id, $product->name, $product->price, $quantity);
        }

        $now = $this->clock->now();
        $shop = $this->catalog->shop();
        $ticket = Ticket::draft(
            $this->ids->ticketId(),
            $shop->id,
            $this->catalog->openBusinessDayId(),
            $cashier->id,
            $cashier->name,
            $idempotencyKey,
            $lines,
            $now,
        );

        $numRef = $this->freeNumRef($now);
        $concept = mb_substr($shop->displayName . ' ' . $numRef, 0, 40);
        try {
            $qr = $this->gateway->createQr($ticket->id, $ticket->total, $concept, $numRef);
        } catch (PaymentGatewayException) {
            throw new CounterException(CounterMessage::PaymentUnavailable);
        }

        $attempt = PaymentAttempt::issue($this->ids->ticketId(), $ticket->id, $qr, $numRef, $ticket->total, $now);
        try {
            $this->tickets->save($ticket, $attempt);
        } catch (DuplicateIdempotencyKey) {
            // A concurrent request with the same key won the race. Answer with its ticket.
            $winner = $this->tickets->findByKey($idempotencyKey)
                ?? throw new CounterException(CounterMessage::Internal);

            return $this->replay($winner, $request);
        }

        return new CreatedTicket($ticket, $attempt);
    }

    private function replay(Ticket $existing, CreateTicketRequest $request): CreatedTicket
    {
        if (!$existing->sameRequest($request->cashierId, $request->quantities())) {
            throw new CounterException(CounterMessage::IdempotencyConflict);
        }
        $attempt = $this->tickets->latestAttempt($existing->id)
            ?? throw new CounterException(CounterMessage::Internal);

        return new CreatedTicket($existing, $attempt, true);
    }

    private function freeNumRef(\DateTimeImmutable $now): string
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
