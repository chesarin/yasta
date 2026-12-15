<?php

declare(strict_types=1);

// Runs once before each deploy. Migration 006 expects two objects that Supabase ships with.
// On plain Postgres they are created here; on Supabase both exist and nothing changes.

require __DIR__ . '/../backend/vendor/autoload.php';

use Yasta\Infrastructure\Persistence\Connection;

$db = Connection::fromEnv();
$db->exec(<<<'SQL'
    DO $$
    BEGIN
        IF NOT EXISTS (SELECT 1 FROM pg_roles WHERE rolname = 'anon') THEN
            CREATE ROLE anon NOLOGIN;
        END IF;
        IF NOT EXISTS (SELECT 1 FROM pg_publication WHERE pubname = 'supabase_realtime') THEN
            CREATE PUBLICATION supabase_realtime;
        END IF;
    END
    $$;
    SQL);

require __DIR__ . '/../backend/bin/db-setup.php';

// db-setup.php creates this table without RLS, which on Supabase leaves it reachable through the public API.
$db->exec('ALTER TABLE schema_migration ENABLE ROW LEVEL SECURITY');
