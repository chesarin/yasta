<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use DateTimeImmutable;
use PDO;
use PDOException;
use Yasta\Application\DuplicateIdempotencyKey;
use Yasta\Application\Port\TicketStore;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\PaymentAttempt;
use Yasta\Domain\Ticket\Ticket;
use Yasta\Domain\Ticket\TicketLine;
use Yasta\Domain\Ticket\TicketStatus;

final readonly class PostgresTicketRepository implements TicketStore
{
    private const TIME = 'Y-m-d H:i:s.uP';

    public function __construct(private PDO $pdo) {}

    public function findByKey(string $idempotencyKey): ?Ticket
    {
        $id = Db::scalar($this->pdo, 'SELECT id FROM ticket WHERE idempotency_key = ?', [$idempotencyKey]);

        return is_string($id) ? $this->find($id) : null;
    }

    public function find(string $id): ?Ticket
    {
        if (!PostgresShopRepository::isUuid($id)) {
            return null;
        }
        $t = Db::one($this->pdo, 'SELECT t.*, c.name AS cashier_name FROM ticket t JOIN cashier c ON c.id = t.cashier_id WHERE t.id = ?', [$id]);
        if (null === $t) {
            return null;
        }
        $lines = [];
        foreach (Db::rows($this->pdo, 'SELECT * FROM ticket_line WHERE ticket_id = ? ORDER BY product_name', [$id]) as $l) {
            $lines[] = TicketLine::create($l->string('product_id'), $l->string('product_name'), Centavos::fromInt($l->int('unit_price_centavos')), $l->int('quantity'));
        }

        return new Ticket(
            $t->string('id'),
            $t->string('shop_id'),
            $t->string('business_day_id'),
            $t->string('cashier_id'),
            $t->string('cashier_name'),
            TicketStatus::from($t->string('status')),
            $lines,
            Centavos::fromInt($t->int('total_centavos')),
            $t->string('idempotency_key'),
            $t->time('created_at'),
            $t->nullableTime('confirmed_at'),
            $t->nullableTime('cancelled_at'),
            $t->nullableString('confirmed_transaction_id'),
        );
    }

    public function latestAttempt(string $ticketId): ?PaymentAttempt
    {
        $r = Db::one($this->pdo, 'SELECT * FROM payment_attempt WHERE ticket_id = ? ORDER BY created_at DESC, id LIMIT 1', [$ticketId]);

        return null === $r ? null : self::attempt($r);
    }

    public function attemptByQrId(string $codiQrId): ?PaymentAttempt
    {
        $r = Db::one($this->pdo, 'SELECT * FROM payment_attempt WHERE codi_qr_id = ?', [$codiQrId]);

        return null === $r ? null : self::attempt($r);
    }

    public function save(Ticket $ticket, PaymentAttempt $attempt): void
    {
        $this->pdo->beginTransaction();
        try {
            Db::run(
                $this->pdo,
                'INSERT INTO ticket (id, shop_id, business_day_id, cashier_id, status, total_centavos, idempotency_key, created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$ticket->id, $ticket->shopId, $ticket->businessDayId, $ticket->cashierId, $ticket->status->value, $ticket->total->value(), $ticket->idempotencyKey, $ticket->createdAt->format(self::TIME)]
            );
            foreach ($ticket->lines as $l) {
                Db::run(
                    $this->pdo,
                    'INSERT INTO ticket_line (ticket_id, product_id, product_name, unit_price_centavos, quantity, line_total_centavos) VALUES (?,?,?,?,?,?)',
                    [$ticket->id, $l->productId, $l->productName, $l->unitPrice->value(), $l->quantity, $l->lineTotal()->value()]
                );
            }
            Db::run(
                $this->pdo,
                'INSERT INTO payment_attempt (id, ticket_id, codi_qr_id, num_ref, qr_string, amount_centavos, expires_at, created_at) VALUES (?,?,?,?,?,?,?,?)',
                [$attempt->id, $attempt->ticketId, $attempt->codiQrId, $attempt->numRef, $attempt->qrString, $attempt->amount->value(), $attempt->expiresAt->format(self::TIME), $attempt->createdAt->format(self::TIME)]
            );
            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            if ('23505' === $e->getCode() && str_contains($e->getMessage(), 'idempotency_key')) {
                throw new DuplicateIdempotencyKey('Idempotency key already used.', 0, $e);
            }
            throw $e;
        }
    }

    public function numRefInUse(string $numRef, DateTimeImmutable $now): bool
    {
        return false !== Db::scalar($this->pdo, "SELECT 1 FROM payment_attempt a JOIN ticket t ON t.id = a.ticket_id WHERE a.num_ref = ? AND a.expires_at > ? AND t.status = 'awaiting_payment' LIMIT 1", [$numRef, $now->format(self::TIME)]);
    }

    private static function attempt(Row $r): PaymentAttempt
    {
        return new PaymentAttempt(
            $r->string('id'),
            $r->string('ticket_id'),
            $r->string('codi_qr_id'),
            $r->string('num_ref'),
            $r->string('qr_string'),
            Centavos::fromInt($r->int('amount_centavos')),
            $r->time('expires_at'),
            $r->time('created_at'),
        );
    }

    public function isDayOpen(string $businessDayId): bool
    {
        return true === Db::scalar($this->pdo, "SELECT status = 'open' FROM business_day WHERE id = ?", [$businessDayId]);
    }

    public function cancel(Ticket $cancelled): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->requireAwaitingOnOpenDay($cancelled->id, $cancelled->businessDayId);
            Db::run($this->pdo, "UPDATE ticket SET status = 'cancelled', cancelled_at = ? WHERE id = ?", [($cancelled->cancelledAt ?? new DateTimeImmutable())->format(self::TIME), $cancelled->id]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function addAttempt(PaymentAttempt $attempt, string $idempotencyKey): void
    {
        $ticket = $this->find($attempt->ticketId) ?? throw new CounterException(CounterMessage::NotFound);
        $this->pdo->beginTransaction();
        try {
            $this->requireAwaitingOnOpenDay($ticket->id, $ticket->businessDayId);
            Db::run(
                $this->pdo,
                'INSERT INTO payment_attempt (id, ticket_id, codi_qr_id, num_ref, qr_string, amount_centavos, expires_at, created_at, idempotency_key) VALUES (?,?,?,?,?,?,?,?,?)',
                [$attempt->id, $attempt->ticketId, $attempt->codiQrId, $attempt->numRef, $attempt->qrString, $attempt->amount->value(), $attempt->expiresAt->format(self::TIME), $attempt->createdAt->format(self::TIME), $idempotencyKey]
            );
            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            if ('23505' === $e->getCode() && str_contains($e->getMessage(), 'idempotency_key')) {
                throw new DuplicateIdempotencyKey('Idempotency key already used.', 0, $e);
            }
            throw $e;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findAttemptByKey(string $ticketId, string $idempotencyKey): ?PaymentAttempt
    {
        $r = Db::one($this->pdo, 'SELECT * FROM payment_attempt WHERE ticket_id = ? AND idempotency_key = ?', [$ticketId, $idempotencyKey]);

        return null === $r ? null : self::attempt($r);
    }

    public function attempts(string $ticketId): array
    {
        $out = [];
        foreach (Db::rows($this->pdo, 'SELECT * FROM payment_attempt WHERE ticket_id = ? ORDER BY created_at, id', [$ticketId]) as $r) {
            $out[] = self::attempt($r);
        }

        return $out;
    }

    /** Locks the day (shared) and the ticket, then refuses unless it is still awaiting payment on an open day. */
    private function requireAwaitingOnOpenDay(string $ticketId, string $businessDayId): void
    {
        if (true !== Db::scalar($this->pdo, "SELECT status = 'open' FROM business_day WHERE id = ? FOR SHARE", [$businessDayId])) {
            throw new CounterException(CounterMessage::DayClosed);
        }
        $status = Db::scalar($this->pdo, 'SELECT status FROM ticket WHERE id = ? FOR UPDATE', [$ticketId]);
        if ('confirmed' === $status) {
            throw new CounterException(CounterMessage::TicketAlreadyConfirmed);
        }
        if ('awaiting_payment' !== $status) {
            throw new CounterException(CounterMessage::TicketNotAwaiting);
        }
    }
}
