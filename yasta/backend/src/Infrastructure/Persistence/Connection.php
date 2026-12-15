<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use InvalidArgumentException;
use PDO;

/** Opens a Postgres session. Use the direct or session-pooler URL, not the transaction pooler. */
final class Connection
{
    public static function fromEnv(): PDO
    {
        $url = getenv('DATABASE_URL');
        if (false === $url || '' === $url) {
            throw new InvalidArgumentException('DATABASE_URL is not set.');
        }

        return self::fromUrl($url);
    }

    public static function fromUrl(string $url): PDO
    {
        $p = parse_url($url);
        if (false === $p || !isset($p['host'], $p['path'])) {
            throw new InvalidArgumentException('DATABASE_URL is not a valid postgres URL.');
        }
        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $p['host'],
            $p['port'] ?? 5432,
            ltrim($p['path'], '/'),
        );

        return new PDO(
            $dsn,
            isset($p['user']) ? rawurldecode($p['user']) : null,
            isset($p['pass']) ? rawurldecode($p['pass']) : null,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );
    }
}
