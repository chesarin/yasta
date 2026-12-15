<?php

declare(strict_types=1);

namespace Yasta\Infrastructure;

/** Minimal KEY=VALUE loader for local development. Real environment variables win. */
final class Env
{
    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (str_starts_with(ltrim($line), '#') || !str_contains($line, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            if (false === getenv($key)) {
                putenv($key . '=' . trim($value, " \t\"'"));
            }
        }
    }
}
