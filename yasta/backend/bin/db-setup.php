<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Yasta\Infrastructure\Persistence\Connection;

$pdo = Connection::fromEnv();
$pdo->exec('CREATE TABLE IF NOT EXISTS schema_migration (name text PRIMARY KEY, applied_at timestamptz NOT NULL DEFAULT now())');

$files = glob(__DIR__ . '/../db/migrations/*.sql');
sort($files);
foreach ($files as $file) {
    $name = basename($file);
    $done = $pdo->prepare('SELECT 1 FROM schema_migration WHERE name = ?');
    $done->execute([$name]);
    if (false !== $done->fetchColumn()) {
        continue;
    }
    $pdo->beginTransaction();
    $pdo->exec((string) file_get_contents($file));
    $pdo->prepare('INSERT INTO schema_migration (name) VALUES (?)')->execute([$name]);
    $pdo->commit();
    echo "applied {$name}\n";
}

$pdo->exec((string) file_get_contents(__DIR__ . '/../db/seed.sql'));
echo "seed ok\n";
