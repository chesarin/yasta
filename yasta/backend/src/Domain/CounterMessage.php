<?php

declare(strict_types=1);

namespace Yasta\Domain;

/** Spanish next-step messages for the error codes in contracts/counter-api.md. */
enum CounterMessage: string
{
    case ShopNotReady = 'shop_not_ready';
    case EmptyTicket = 'empty_ticket';
    case InvalidQuantity = 'invalid_quantity';
    case CustomerDataRejected = 'customer_data_rejected';
    case UnknownCashier = 'unknown_cashier';
    case UnknownProduct = 'unknown_product';
    case PaymentUnavailable = 'payment_unavailable';
    case IdempotencyConflict = 'idempotency_conflict';
    case IdempotencyKeyRequired = 'idempotency_key_required';
    case TicketNotAwaiting = 'ticket_not_awaiting';
    case TicketAlreadyConfirmed = 'ticket_already_confirmed';
    case DayClosed = 'day_closed';
    case DayNotOpen = 'day_not_open';
    case PaymentCheckFailed = 'payment_check_failed';
    case NotFound = 'not_found';
    case InvalidRequest = 'invalid_request';
    case MalformedWebhook = 'malformed_webhook';
    case InvalidSignature = 'invalid_signature';
    case Internal = 'internal_error';

    public function httpStatus(): int
    {
        return match ($this) {
            self::EmptyTicket, self::InvalidQuantity, self::CustomerDataRejected, self::InvalidRequest => 422,
            self::UnknownCashier, self::UnknownProduct, self::NotFound => 404,
            self::PaymentUnavailable, self::PaymentCheckFailed => 503,
            self::ShopNotReady, self::IdempotencyConflict, self::TicketNotAwaiting,
            self::TicketAlreadyConfirmed, self::DayClosed, self::DayNotOpen => 409,
            self::IdempotencyKeyRequired, self::MalformedWebhook => 400,
            self::InvalidSignature => 401,
            self::Internal => 500,
        };
    }

    public function message(): string
    {
        return match ($this) {
            self::ShopNotReady => 'La tienda no está lista. Pide que den de alta cajeros y productos.',
            self::EmptyTicket => 'Agrega al menos un producto antes de cobrar.',
            self::InvalidQuantity => 'La cantidad debe ser un número entero de 1 o más.',
            self::CustomerDataRejected => 'No se guardan datos del cliente. Quita esos campos e inténtalo de nuevo.',
            self::UnknownCashier => 'Ese cajero no está disponible. Elige otro cajero de la lista.',
            self::UnknownProduct => 'Ese producto no está disponible. Quítalo y elige otro de la lista.',
            self::PaymentUnavailable => 'No se pudo crear el cobro. Revisa la conexión e inténtalo de nuevo.',
            self::IdempotencyConflict => 'Este cobro ya se envió con otros datos. Vuelve a empezar el ticket.',
            self::IdempotencyKeyRequired => 'Falta la clave del cobro. Recarga la pantalla e inténtalo de nuevo.',
            self::TicketNotAwaiting => 'Este cobro ya no espera pago. Crea un ticket nuevo si hace falta.',
            self::TicketAlreadyConfirmed => 'Este cobro ya está pagado y no se puede cancelar.',
            self::DayClosed => 'Este día ya está cerrado. Crea un ticket nuevo en el día abierto.',
            self::DayNotOpen => 'Ese día ya no está abierto. Recarga el cierre para ver el día actual.',
            self::PaymentCheckFailed => 'No pudimos revisar el pago. Espera un momento e inténtalo de nuevo.',
            self::NotFound => 'No encontramos lo que buscas. Revisa el enlace o vuelve al inicio.',
            self::InvalidRequest => 'La solicitud no es válida. Revisa los datos e inténtalo de nuevo.',
            self::MalformedWebhook => 'El aviso de pago no tiene el formato esperado.',
            self::InvalidSignature => 'La firma del aviso no es válida.',
            self::Internal => 'Algo salió mal. Inténtalo de nuevo en un momento.',
        };
    }
}
