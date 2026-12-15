<?php

declare(strict_types=1);

namespace Yasta\Domain\DailyClose;

use Yasta\Domain\Confirmation\Reason;
use Yasta\Domain\Money\Centavos;

/** The Spanish sentence the owner reads for a payment that could not be applied. */
final class ExceptionMessage
{
    public static function for(Reason $reason, Centavos $amount, ?string $numRef): string
    {
        $pay = $amount->display();
        $ref = null === $numRef || '' === $numRef ? 'sin referencia' : $numRef;

        return match ($reason) {
            Reason::CancelledTicket => "Llegó un pago de {$pay} para el cobro {$ref}, que ya estaba cancelado.",
            Reason::UnknownTicket => "Llegó un pago de {$pay} para el cobro {$ref}, que no corresponde a ningún cobro de la tienda.",
            Reason::DayClosed => "Llegó un pago de {$pay} para el cobro {$ref}, de un día que ya estaba cerrado.",
            Reason::AmountMismatch => "Llegó un pago de {$pay} para el cobro {$ref}, pero el monto no coincide con el cobro.",
            Reason::FeeOrTip => "Llegó un pago de {$pay} para el cobro {$ref} con comisión o propina, y el cobro no se marcó como pagado.",
            Reason::AlreadyConfirmed => "Llegó otro pago de {$pay} para el cobro {$ref}, que ya estaba pagado.",
        };
    }
}
