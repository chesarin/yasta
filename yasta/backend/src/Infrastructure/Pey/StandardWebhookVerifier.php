<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Pey;

use Yasta\Domain\Clock;

/** Standard Webhooks signature check against the raw body. https://www.standardwebhooks.com/ */
final readonly class StandardWebhookVerifier
{
    private const TOLERANCE_SECONDS = 300;

    public function __construct(private string $secret, private Clock $clock) {}

    public function verify(string $id, string $timestamp, string $signatureHeader, string $rawBody): bool
    {
        if ('' === $this->secret || '' === $id || 1 !== preg_match('/^\d+$/', $timestamp)) {
            return false;
        }
        if (abs($this->clock->now()->getTimestamp() - (int) $timestamp) > self::TOLERANCE_SECONDS) {
            return false;
        }
        $expected = base64_encode(hash_hmac('sha256', "{$id}.{$timestamp}.{$rawBody}", $this->key(), true));
        foreach (explode(' ', $signatureHeader) as $candidate) {
            [$version, $signature] = array_pad(explode(',', $candidate, 2), 2, '');
            if ('v1' === $version && hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }

    private function key(): string
    {
        $secret = str_starts_with($this->secret, 'whsec_') ? substr($this->secret, 6) : $this->secret;
        $decoded = base64_decode($secret, true);

        return false === $decoded ? $secret : $decoded;
    }
}
