<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use Yasta\Application\PaymentGatewayException;
use Yasta\Application\Port\PaymentGateway;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\QrCode;

final class FakeGateway implements PaymentGateway
{
    public int $calls = 0;
    public bool $fail = false;
    /** @var list<array{ticketId: string, total: int, concept: string, numRef: string}> */
    public array $requests = [];

    public function createQr(string $ticketId, Centavos $total, string $concept, string $numRef): QrCode
    {
        ++$this->calls;
        $this->requests[] = ['ticketId' => $ticketId, 'total' => $total->value(), 'concept' => $concept, 'numRef' => $numRef];
        if ($this->fail) {
            throw new PaymentGatewayException('pey down');
        }

        return new QrCode('qr-' . $this->calls, '{"fake":"qr-' . $this->calls . '"}');
    }
}
