<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Psr7\Factory\ServerRequestFactory;

final class Http
{
    /**
     * @param App<\Psr\Container\ContainerInterface|null> $app
     * @param array<string, string> $headers
     */
    public static function send(App $app, string $method, string $path, string $rawBody = '', array $headers = []): ResponseInterface
    {
        $request = new ServerRequestFactory()->createServerRequest($method, $path);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        $request->getBody()->write($rawBody);
        $request->getBody()->rewind();

        return $app->handle($request);
    }

    /**
     * @param App<\Psr\Container\ContainerInterface|null> $app
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    public static function json(App $app, string $method, string $path, array $body = [], array $headers = []): ResponseInterface
    {
        return self::send(
            $app,
            $method,
            $path,
            json_encode($body, JSON_THROW_ON_ERROR),
            ['Content-Type' => 'application/json'] + $headers,
        );
    }

    /** @return array<string, mixed> */
    public static function decode(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \UnexpectedValueException('Response is not a JSON object.');
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /** Reads a dotted path such as "ticket.total_centavos" from decoded JSON. */
    public static function at(mixed $data, string $path): mixed
    {
        foreach (explode('.', $path) as $key) {
            if (!is_array($data) || !array_key_exists($key, $data)) {
                throw new \UnexpectedValueException("Missing {$path}");
            }
            $data = $data[$key];
        }

        return $data;
    }

    public static function text(mixed $data, string $path): string
    {
        $v = self::at($data, $path);

        return is_string($v) ? $v : throw new \UnexpectedValueException("{$path} is not a string");
    }

    public static function int(mixed $data, string $path): int
    {
        $v = self::at($data, $path);

        return is_int($v) ? $v : throw new \UnexpectedValueException("{$path} is not an int");
    }

    /** @return list<mixed> */
    public static function list(mixed $data, string $path): array
    {
        $v = self::at($data, $path);

        return is_array($v) ? array_values($v) : throw new \UnexpectedValueException("{$path} is not a list");
    }
}
