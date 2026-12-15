<?php

declare(strict_types=1);

namespace Yasta\Tests\Support;

use PDO;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\SkippedWithMessageException;
use Yasta\Infrastructure\Persistence\Connection;
use Yasta\Infrastructure\Persistence\Db;

/**
 * DESTRUCTIVE: drops and recreates schema public on TEST_DATABASE_URL, then applies migrations and seed.
 * Skips the test when TEST_DATABASE_URL is not set.
 */
final class TestDatabase
{
    public const SHOP = '00000000-0000-4000-8000-000000000001';
    public const ANA = '00000000-0000-4000-8000-0000000000a1';
    public const AMERICANO = '00000000-0000-4000-8000-0000000000b1';
    public const PAN = '00000000-0000-4000-8000-0000000000b2';

    public static function fresh(): PDO
    {
        $url = getenv('TEST_DATABASE_URL');
        if (false === $url || '' === $url) {
            throw new SkippedWithMessageException('TEST_DATABASE_URL is not set.');
        }
        $pdo = Connection::fromUrl($url);
        $pdo->exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;');
        $pdo->exec("DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN CREATE ROLE anon NOLOGIN; END IF; END \$\$;");
        $pdo->exec("DO \$\$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_publication WHERE pubname = 'supabase_realtime') THEN CREATE PUBLICATION supabase_realtime; END IF; END \$\$;");
        $files = glob(__DIR__ . '/../../db/migrations/*.sql');
        Assert::assertIsArray($files);
        sort($files);
        foreach ($files as $file) {
            $pdo->exec((string) file_get_contents($file));
        }
        $pdo->exec((string) file_get_contents(__DIR__ . '/../../db/seed.sql'));

        return $pdo;
    }

    public static function openDayId(PDO $pdo): string
    {
        return Db::text($pdo, "SELECT id FROM business_day WHERE status = 'open'");
    }
}
