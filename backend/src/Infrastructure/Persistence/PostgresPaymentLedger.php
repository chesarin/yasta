<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use PDO;
use PDOException;
use Throwable;
use Yasta\Application\Port\PaymentLedger;
use Yasta\Domain\Confirmation\ApplyPayment;
use Yasta\Domain\Confirmation\PaymentReport;

/** One transaction per report: lock the ticket, decide, confirm, store the notice. */
final readonly class PostgresPaymentLedger implements PaymentLedger
{
    private const TIME = 'Y-m-d H:i:s.uP';

    public function __construct(private PDO $pdo, private PostgresTicketRepository $tickets, private ApplyPayment $rules = new ApplyPayment()) {}

    public function apply(PaymentReport $report): bool
    {
        $this->pdo->beginTransaction();
        try {
            if ($this->alreadySeen($report)) {
                $this->pdo->rollBack();

                return false;
            }
            $attempt = null !== $report->codiQrId ? $this->tickets->attemptByQrId($report->codiQrId) : null;
            $ticket = null;
            if (null !== $attempt) {
                Db::run($this->pdo, 'SELECT 1 FROM ticket WHERE id = ? FOR UPDATE', [$attempt->ticketId]);
                $ticket = $this->tickets->find($attempt->ticketId);
            }
            $dayOpen = null !== $ticket && $this->isOpen($ticket->businessDayId);
            $decision = $this->rules->decide($report, $attempt, $ticket, $dayOpen);

            if ($decision->confirmsTicket() && null !== $ticket) {
                $confirmed = $ticket->confirm($report->transactionId, $report->receivedAt, true);
                Db::run(
                    $this->pdo,
                    "UPDATE ticket SET status = 'confirmed', confirmed_at = ?, confirmed_transaction_id = ? WHERE id = ? AND status = 'awaiting_payment'",
                    [$report->receivedAt->format(self::TIME), $confirmed->confirmedTransactionId, $ticket->id]
                );
            }
            Db::run(
                $this->pdo,
                'INSERT INTO payment_notice (webhook_id, transaction_id, codi_qr_id, num_ref, amount_centavos, business_day_id, ticket_id, outcome, reason, received_at) VALUES (?,?,?,?,?,?,?,?,?,?)',
                [
                    $report->webhookId, $report->transactionId, $report->codiQrId, $report->numRef, $decision->amount->value(),
                    $this->noticeDayId($ticket?->businessDayId), $decision->ticketId, $decision->outcome->value, $decision->reason?->value,
                    $report->receivedAt->format(self::TIME),
                ]
            );
            $this->pdo->commit();

            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            if ('23505' === $e->getCode()) {
                return false; // a concurrent delivery of the same webhook or transaction won
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function alreadySeen(PaymentReport $report): bool
    {
        return false !== Db::scalar($this->pdo, 'SELECT 1 FROM payment_notice WHERE transaction_id = ? OR (?::text IS NOT NULL AND webhook_id = ?) LIMIT 1', [$report->transactionId, $report->webhookId, $report->webhookId]);
    }

    private function isOpen(string $businessDayId): bool
    {
        return true === Db::scalar($this->pdo, "SELECT status = 'open' FROM business_day WHERE id = ? FOR SHARE", [$businessDayId]);
    }

    /** The notice belongs to the day that is open now, whatever day the ticket was on. */
    private function noticeDayId(?string $ticketDayId): string
    {
        $open = Db::scalar($this->pdo, "SELECT id FROM business_day WHERE status = 'open' ORDER BY opened_at LIMIT 1");
        if (is_string($open)) {
            return $open;
        }

        return $ticketDayId ?? throw new \RuntimeException('No open business day.');
    }
}
