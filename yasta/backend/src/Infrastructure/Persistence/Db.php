<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Persistence;

use PDO;
use PDOStatement;
use RuntimeException;

/** Thin typed wrapper over PDO prepared statements. */
final class Db
{
    /** @param list<scalar|null> $params */
    public static function run(PDO $pdo, string $sql, array $params = []): PDOStatement
    {
        $st = $pdo->prepare($sql);
        if (false === $st) {
            throw new RuntimeException('Could not prepare statement.');
        }
        $st->execute($params);

        return $st;
    }

    /**
     * @param list<scalar|null> $params
     *
     * @return list<Row>
     */
    public static function rows(PDO $pdo, string $sql, array $params = []): array
    {
        $out = [];
        foreach (self::run($pdo, $sql, $params)->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (is_array($row)) {
                $out[] = new Row($row);
            }
        }

        return $out;
    }

    /** @param list<scalar|null> $params */
    public static function one(PDO $pdo, string $sql, array $params = []): ?Row
    {
        $row = self::run($pdo, $sql, $params)->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? new Row($row) : null;
    }

    /** @param list<scalar|null> $params */
    public static function first(PDO $pdo, string $sql, array $params = []): Row
    {
        return self::one($pdo, $sql, $params) ?? throw new RuntimeException('Expected one row.');
    }

    /** @param list<scalar|null> $params */
    public static function text(PDO $pdo, string $sql, array $params = []): string
    {
        $v = self::scalar($pdo, $sql, $params);

        return is_string($v) ? $v : throw new RuntimeException('Expected a text value.');
    }

    /** @param list<scalar|null> $params */
    public static function number(PDO $pdo, string $sql, array $params = []): int
    {
        $v = self::scalar($pdo, $sql, $params);

        return is_int($v) ? $v : throw new RuntimeException('Expected an integer value.');
    }

    /** @param list<scalar|null> $params */
    public static function scalar(PDO $pdo, string $sql, array $params = []): mixed
    {
        return self::run($pdo, $sql, $params)->fetchColumn();
    }

    /**
     * @param list<scalar|null> $params
     *
     * @return list<string>
     */
    public static function column(PDO $pdo, string $sql, array $params = []): array
    {
        $out = [];
        foreach (self::run($pdo, $sql, $params)->fetchAll(PDO::FETCH_COLUMN) as $v) {
            $out[] = (string) (is_scalar($v) ? $v : '');
        }

        return $out;
    }
}
