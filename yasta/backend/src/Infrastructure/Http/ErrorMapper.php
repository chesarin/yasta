<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Http;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\Exception\HttpNotFoundException;
use Throwable;
use Yasta\Domain\CounterException;
use Yasta\Domain\CounterMessage;

/** Turns any failure into `{ code, message }` Spanish JSON. Never leaks traces or provider payloads. */
final readonly class ErrorMapper
{
    public function __construct(private ResponseFactoryInterface $responses) {}

    public function __invoke(ServerRequestInterface $request, Throwable $e): ResponseInterface
    {
        $error = match (true) {
            $e instanceof CounterException => $e->error,
            $e instanceof HttpNotFoundException => CounterMessage::NotFound,
            default => CounterMessage::Internal,
        };

        return $this->respond($error);
    }

    public function respond(CounterMessage $error): ResponseInterface
    {
        $response = $this->responses->createResponse($error->httpStatus())
            ->withHeader('Content-Type', 'application/json; charset=utf-8');
        $response->getBody()->write(json_encode(
            ['code' => $error->value, 'message' => $error->message()],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE,
        ));

        return $response;
    }
}
