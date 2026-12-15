<?php

declare(strict_types=1);

namespace Yasta\Application\Port;

use Yasta\Application\PaidTransaction;
use Yasta\Application\PaymentGatewayException;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\QrCode;

interface PaymentGateway
{
    /** @throws PaymentGatewayException when the provider cannot issue a QR */
    public function createQr(string $ticketId, Centavos $total, string $concept, string $numRef): QrCode;

    /**
     * Paid CoDi transactions of one QR (first page only).
     *
     * @return list<PaidTransaction>
     *
     * @throws PaymentGatewayException when Pey cannot be reached or does not know the QR
     */
    public function paidTransactions(string $codiQrId): array;
}
