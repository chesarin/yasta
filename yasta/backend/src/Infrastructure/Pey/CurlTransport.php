<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Pey;

use Yasta\Application\PaymentGatewayException;

final class CurlTransport implements HttpTransport
{
    public function __construct(private readonly int $timeoutSeconds = 8) {}

    public function request(string $method, string $url, array $headers, ?string $body): HttpResponse
    {
        if ('' === $method) {
            throw new PaymentGatewayException('empty HTTP method');
        }
        $ch = curl_init($url);
        if (false === $ch) {
            throw new PaymentGatewayException('curl init failed');
        }
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = "{$name}: {$value}";
        }
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $lines);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeoutSeconds);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
        if (null !== $body) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $result = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if (!is_string($result)) {
            throw new PaymentGatewayException('transport error: ' . $error);
        }

        return new HttpResponse($status, $result);
    }
}
