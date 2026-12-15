<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yasta\Application\CancelTicket;
use Yasta\Application\CreatedTicket;
use Yasta\Application\CreateTicket;
use Yasta\Application\CreateTicketRequest;
use Yasta\Application\GetTicket;
use Yasta\Application\IssuePaymentCode;
use Yasta\Application\RefreshPayment;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\TicketStatus;

final readonly class TicketAction
{
    public function __construct(
        private CreateTicket $createTicket,
        private GetTicket $getTicket,
        private CancelTicket $cancelTicket,
        private IssuePaymentCode $issuePaymentCode,
        private RefreshPayment $refreshPayment,
    ) {}

    public function create(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $key = trim($request->getHeaderLine('Idempotency-Key'));
        if ('' === $key || strlen($key) > 200) {
            throw new CounterException(CounterMessage::IdempotencyKeyRequired);
        }
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            throw new CounterException(CounterMessage::InvalidRequest);
        }
        $created = ($this->createTicket)($key, CreateTicketRequest::fromArray($body));

        return Json::respond($response, self::present($created), $created->replayed ? 200 : 201);
    }

    /** @param array{id: string} $args */
    public function show(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        return Json::respond($response, self::present(($this->getTicket)($args['id'])));
    }

    /** @param array{id: string} $args */
    public function cancel(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        ($this->cancelTicket)($args['id']);

        return Json::respond($response, self::present(($this->getTicket)($args['id'])));
    }

    /** @param array{id: string} $args */
    public function paymentCode(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        $key = trim($request->getHeaderLine('Idempotency-Key'));
        if ('' === $key || strlen($key) > 200) {
            throw new CounterException(CounterMessage::IdempotencyKeyRequired);
        }
        $attempt = ($this->issuePaymentCode)($args['id'], $key);

        return Json::respond($response, ['payment' => self::presentPayment($attempt)]);
    }

    /** @param array{id: string} $args */
    public function refreshPayment(ServerRequestInterface $request, ResponseInterface $response, array $args): ResponseInterface
    {
        ($this->refreshPayment)($args['id']);

        return Json::respond($response, self::present(($this->getTicket)($args['id'])));
    }

    /** @return array<string, string> */
    public static function presentPayment(\Yasta\Domain\Ticket\PaymentAttempt $a): array
    {
        return [
            'qr_string' => $a->qrString,
            'num_ref' => $a->numRef,
            'expires_at' => $a->expiresAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s\\Z'),
        ];
    }

    /** @return array<string, mixed> */
    public static function present(CreatedTicket $c): array
    {
        $t = $c->ticket;
        $out = ['ticket' => [
            'id' => $t->id,
            'status' => $t->status->value,
            'cashier_name' => $t->cashierName,
            'lines' => array_map(static fn($l) => [
                'product_name' => $l->productName,
                'quantity' => $l->quantity,
                'unit_price_centavos' => $l->unitPrice->value(),
                'line_total_centavos' => $l->lineTotal()->value(),
                'line_total_display' => $l->lineTotal()->display(),
            ], $t->lines),
            'total_centavos' => $t->total->value(),
            'total_display' => $t->total->display(),
        ]];
        if (TicketStatus::AwaitingPayment === $t->status) {
            $out['payment'] = self::presentPayment($c->payment);
        }

        return $out;
    }
}
