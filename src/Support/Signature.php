<?php

declare(strict_types=1);

namespace Paykit\Support;

/**
 * One place for every signature comparison in the package.
 *
 * `hash_equals()` is already constant-time for two strings of the same length,
 * but it returns as soon as the lengths differ, so how long the answer takes
 * tells the caller whether the length of what they presented was right. Hashing
 * both sides to a fixed 32 bytes first removes that: the comparison then
 * depends on neither the length nor the contents of the presented signature.
 *
 * This is defence in depth, not a fix for a live hole - the length of a
 * signature is not worth much on its own. It is here so every driver compares
 * the same way, and so a new driver cannot quietly hand-roll its own.
 */
final class Signature
{
    /**
     * An empty signature is never a match, whichever side it is on. A driver
     * that forgot to refuse a missing header cannot pass one by accident.
     */
    public static function equals(string $expected, string $presented): bool
    {
        if ($expected === '' || $presented === '') {
            return false;
        }

        return hash_equals(self::digest($expected), self::digest($presented));
    }

    private static function digest(string $value): string
    {
        return hash('sha256', $value, true);
    }
}
