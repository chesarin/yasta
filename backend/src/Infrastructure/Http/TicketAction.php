<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Yasta\Application\CreatedTicket;
use Yasta\Application\CreateTicket;
use Yasta\Application\CreateTicketRequest;
use Yasta\Application\GetTicket;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Domain\Ticket\TicketStatus;

final readonly class TicketAction
{
    public function __construct(private CreateTicket $createTicket, private GetTicket $getTicket) {}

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
            $out['payment'] = [
                'qr_string' => $c->payment->qrString,
                'num_ref' => $c->payment->numRef,
                'expires_at' => $c->payment->expiresAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z'),
            ];
        }

        return $out;
    }
}
