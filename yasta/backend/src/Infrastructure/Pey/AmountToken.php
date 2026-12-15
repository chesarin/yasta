<?php

declare(strict_types=1);

namespace Yasta\Infrastructure\Pey;

use Yasta\Domain\Money\Centavos;

/** Money crosses the Pey boundary as an exact decimal token, never as a binary float. */
final class AmountToken
{
    /** The pesos token Pey expects, for example "19.99". */
    public static function format(Centavos $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount->value(), 100), $amount->value() % 100);
    }

    /** The raw JSON number after `"amount":` in a webhook body, before any float decoding. */
    public static function fromRawBody(string $rawBody): ?string
    {
        return 1 === preg_match('/"amount"\s*:\s*(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/', $rawBody, $m) ? $m[1] : null;
    }

    /** Null unless the token is a non-negative decimal with at most two fractional digits. */
    public static function toCentavos(string $token): ?Centavos
    {
        if (1 !== preg_match('/^\d+(?:\.\d{1,2}|\.0+)?$/', $token)) {
            return null;
        }
        // Allow trailing zeros beyond two digits only when they are all zero ("90.000" is still 90.00).
        [$whole, $fraction] = array_pad(explode('.', $token, 2), 2, '');
        $fraction = rtrim($fraction, '0');
        if (strlen($fraction) > 2) {
            return null;
        }

        return Centavos::parse($whole . ('' === $fraction ? '' : '.' . $fraction));
    }
}
