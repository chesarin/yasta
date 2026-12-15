<?php

declare(strict_types=1);

namespace Yasta\Infrastructure;

use Yasta\Application\Port\Ids;

final class RandomIds implements Ids
{
    public function ticketId(): string
    {
        $b = random_bytes(16);
        $b[6] = chr((ord($b[6]) & 0x0F) | 0x40);
        $b[8] = chr((ord($b[8]) & 0x3F) | 0x80);
        $h = bin2hex($b);

        return sprintf('%s-%s-%s-%s-%s', substr($h, 0, 8), substr($h, 8, 4), substr($h, 12, 4), substr($h, 16, 4), substr($h, 20));
    }

    public function numRef(): string
    {
        return sprintf('%07d', random_int(1, 9_999_999));
    }
}
