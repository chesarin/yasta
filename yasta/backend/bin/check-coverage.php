<?php

declare(strict_types=1);

/**
 * Fails when line coverage of the files under a directory is below a threshold.
 * Usage: php bin/check-coverage.php coverage.xml src/Domain 80
 */
if ($argc !== 4) {
    fwrite(STDERR, "Usage: check-coverage.php <clover.xml> <path-fragment> <min-percent>\n");
    exit(2);
}
[, $clover, $fragment, $min] = $argv;
$xml = is_file($clover) ? simplexml_load_file($clover) : false;
if (false === $xml) {
    fwrite(STDERR, "Cannot read {$clover}. Run composer test:coverage first.\n");
    exit(2);
}

$statements = $covered = 0;
foreach ($xml->xpath('//file') ?: [] as $file) {
    $name = str_replace('\\', '/', (string) $file['name']);
    if (!str_contains($name, '/' . trim($fragment, '/') . '/')) {
        continue;
    }
    foreach ($file->line as $line) {
        if ('stmt' === (string) $line['type']) {
            ++$statements;
            if ((int) $line['count'] > 0) {
                ++$covered;
            }
        }
    }
}
if (0 === $statements) {
    fwrite(STDERR, "No statements found under {$fragment}. Is a coverage driver (pcov or Xdebug) enabled?\n");
    exit(2);
}
$percent = 100 * $covered / $statements;
printf("Line coverage of %s: %.1f%% (%d/%d), minimum %s%%\n", $fragment, $percent, $covered, $statements, $min);
exit($percent + 1e-9 >= (float) $min ? 0 : 1);
