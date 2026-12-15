<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Pey;

use InvalidArgumentException;
use Yasta\Application\PaymentGatewayException;
use Yasta\Application\Port\PaymentGateway;
use Yasta\Domain\Money\Centavos;
use Yasta\Domain\Ticket\QrCode;

/** The only place that speaks Pey JSON. See contracts/pey-codi.md. */
final readonly class PeyCoDiClient implements PaymentGateway
{
    public const EXPIRATION_SECONDS = 600;

    public function __construct(private HttpTransport $http, private string $baseUrl, private string $apiKey) {}

    public function createQr(string $ticketId, Centavos $total, string $concept, string $numRef): QrCode
    {
        if (0 === $total->value()) {
            throw new InvalidArgumentException('Pey is never asked for a zero amount.');
        }
        $rest = json_encode([
            'concept' => mb_substr($concept, 0, 40),
            'expiration' => self::EXPIRATION_SECONDS,
            'numRef' => $numRef,
            'generateImage' => false,
            'metadata' => ['ticketId' => $ticketId],
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        // The amount is spliced in as a raw two-decimal token so it never passes through a float.
        $body = '{"amount":' . AmountToken::format($total) . ',' . substr($rest, 1);

        $response = $this->http->request('POST', rtrim($this->baseUrl, '/') . '/codi/qr', [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Content-Type' => 'application/json',
        ], $body);

        if ($response->status < 200 || $response->status >= 300) {
            // Status only. Neither body nor key is logged or surfaced.
            throw new PaymentGatewayException('Pey create QR failed with HTTP ' . $response->status);
        }
        $data = json_decode($response->body, true);
        if (!is_array($data) || !is_string($data['id'] ?? null) || !is_string($data['qrString'] ?? null)) {
            throw new PaymentGatewayException('Pey create QR returned an unexpected body.');
        }

        return new QrCode($data['id'], $data['qrString']);
    }
}
