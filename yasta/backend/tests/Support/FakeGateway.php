<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use Yasta\Application\PaidTransaction;
use Yasta\Application\PaymentGatewayException;
use Yasta\Application\Port\PaymentGateway;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\QrCode;

final class FakeGateway implements PaymentGateway
{
    public int $calls = 0;
    public bool $fail = false;
    public bool $lookupFails = false;
    public int $lookups = 0;
    /** @var list<array{ticketId: string, total: int, concept: string, numRef: string}> */
    public array $requests = [];
    /** @var array<string, list<PaidTransaction>> paid transactions by QR id */
    public array $paid = [];

    public function createQr(string $ticketId, Centavos $total, string $concept, string $numRef): QrCode
    {
        ++$this->calls;
        $this->requests[] = ['ticketId' => $ticketId, 'total' => $total->value(), 'concept' => $concept, 'numRef' => $numRef];
        if ($this->fail) {
            throw new PaymentGatewayException('pey down');
        }

        return new QrCode('qr-' . $this->calls, '{"fake":"qr-' . $this->calls . '"}');
    }

    public function paidTransactions(string $codiQrId): array
    {
        ++$this->lookups;
        if ($this->lookupFails) {
            throw new PaymentGatewayException('pey down');
        }

        return $this->paid[$codiQrId] ?? [];
    }
}
