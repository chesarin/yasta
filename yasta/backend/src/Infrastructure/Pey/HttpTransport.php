<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Pey;

use Yasta\Application\PaymentGatewayException;

interface HttpTransport
{
    /**
     * @param array<string, string> $headers
     *
     * @throws PaymentGatewayException when the network call fails
     */
    public function request(string $method, string $url, array $headers, ?string $body): HttpResponse;
}
