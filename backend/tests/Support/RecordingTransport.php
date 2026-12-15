<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use Yasta\Infrastructure\Pey\HttpResponse;
use Yasta\Infrastructure\Pey\HttpTransport;

final class RecordingTransport implements HttpTransport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string}> */
    public array $requests = [];

    public function __construct(private readonly int $status, private readonly string $body) {}

    public function request(string $method, string $url, array $headers, ?string $body): HttpResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body];

        return new HttpResponse($this->status, $this->body);
    }
}
