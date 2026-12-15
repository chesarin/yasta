<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Yasta\Infrastructure\Http\App;

final class HealthTest extends TestCase
{
    public function testHealthReturnsOk(): void
    {
        $response = App::create()->handle(new ServerRequestFactory()->createServerRequest('GET', '/health'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('{"status":"ok"}', (string) $response->getBody());
    }

    public function testUnknownRouteIsSpanishJson(): void
    {
        $response = App::create()->handle(new ServerRequestFactory()->createServerRequest('GET', '/nope'));
        self::assertSame(404, $response->getStatusCode());
        $body = json_decode((string) $response->getBody(), true);
        self::assertIsArray($body);
        self::assertSame('not_found', $body['code']);
    }
}
