<?php

declare(strict_types=1);

namespace Yasta\Tests\Unit;

use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slim\Psr7\Factory\ResponseFactory;
use Slim\Psr7\Factory\ServerRequestFactory;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;
use Yasta\Infrastructure\Http\ErrorMapper;

final class ErrorMapperTest extends TestCase
{
    public function testMapsDomainErrorToSpanishJson(): void
    {
        $mapper = new ErrorMapper(new ResponseFactory());
        $response = $mapper(
            new ServerRequestFactory()->createServerRequest('POST', '/api/tickets'),
            new CounterException(CounterMessage::EmptyTicket),
        );

        self::assertSame(422, $response->getStatusCode());
        self::assertSame(
            ['code' => 'empty_ticket', 'message' => 'Agrega al menos un producto antes de cobrar.'],
            json_decode((string) $response->getBody(), true),
        );
    }

    public function testUnexpectedErrorsDoNotLeakDetails(): void
    {
        $mapper = new ErrorMapper(new ResponseFactory());
        $response = $mapper(
            new ServerRequestFactory()->createServerRequest('GET', '/x'),
            new RuntimeException('SQLSTATE secret trace'),
        );

        self::assertSame(500, $response->getStatusCode());
        self::assertStringNotContainsString('SQLSTATE', (string) $response->getBody());
    }
}
