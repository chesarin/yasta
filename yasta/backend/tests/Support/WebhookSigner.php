<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

/** Signs fixtures the Standard Webhooks way. The secret is fake and lives only in tests. */
final class WebhookSigner
{
    public const SECRET = 'whsec_dGVzdC1zZWNyZXQtZm9yLXlhc3RhLXRlc3Rz';

    /** @return array<string, string> */
    public static function headers(string $id, string $body, int $timestamp, string $secret = self::SECRET): array
    {
        $key = base64_decode(substr($secret, 6), true);
        $sig = base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$body}", (string) $key, true));

        return [
            'webhook-id' => $id,
            'webhook-timestamp' => (string) $timestamp,
            'webhook-signature' => 'v1,' . $sig,
        ];
    }
}
