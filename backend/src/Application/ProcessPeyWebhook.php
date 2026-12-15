<?php

declare(strict_types=1);

namespace Yasta\Application;

use Yasta\Application\Port\PaymentLedger;
use Yasta\Domain\Clock;
use Yasta\Domain\Confirmation\PaymentReport;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Infrastructure\Pey\AmountToken;

/** Turns a signature-verified raw webhook body into a payment report and hands it to the ledger. */
final readonly class ProcessPeyWebhook
{
    public const EVENT = 'codi.qr.payment_received';

    public function __construct(private PaymentLedger $ledger, private Clock $clock) {}

    public function __invoke(string $webhookId, string $rawBody): void
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data) || array_is_list($data)) {
            throw new CounterException(CounterMessage::MalformedWebhook);
        }
        if (self::EVENT !== ($data['type'] ?? null)) {
            return;
        }
        $transactionId = $data['transactionId'] ?? null;
        if (!is_string($transactionId) || '' === $transactionId) {
            throw new CounterException(CounterMessage::MalformedWebhook);
        }
        $meta = $data['metadata'] ?? null;
        $external = is_array($meta) && is_array($meta['externalMetadata'] ?? null) ? $meta['externalMetadata'] : [];
        $ticketId = $external['ticketId'] ?? null;
        $token = AmountToken::fromRawBody($rawBody);

        // Payer fields in `metadata` are never read, stored, or logged.
        $this->ledger->apply(new PaymentReport(
            $webhookId,
            $transactionId,
            is_string($data['codiQrId'] ?? null) ? $data['codiQrId'] : null,
            is_string($data['numRef'] ?? null) ? $data['numRef'] : null,
            null === $token ? null : AmountToken::toCentavos($token),
            is_string($ticketId) ? $ticketId : null,
            $this->clock->now(),
        ));
    }
}
