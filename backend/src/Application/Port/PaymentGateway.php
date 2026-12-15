<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

use Yasta\Application\PaymentGatewayException;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\QrCode;

interface PaymentGateway
{
    /** @throws PaymentGatewayException when the provider cannot issue a QR */
    public function createQr(string $ticketId, Centavos $total, string $concept, string $numRef): QrCode;
}
