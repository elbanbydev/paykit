<?php

declare(strict_types=1);

namespace Paykit\Support;

/**
 * How many decimal places a currency's minor unit has.
 *
 * Almost every currency has two (piastres, cents, halalas). Three of the
 * gateways this package supports sell into currencies that do not: the Gulf
 * dinars and rials have three decimals, and the yen, won and a dozen others
 * have none at all. Getting this wrong is not a rounding detail - it is a
 * payment for ten or a hundred times the amount the merchant meant.
 *
 * The table is ISO 4217's minor-unit list. A currency that is not in it is
 * treated as two decimals, which is the case for every other code the
 * gateways here accept.
 */
final class Currency
{
    /**
     * Currencies whose minor unit is not two decimal places.
     *
     * @var array<string, int>
     */
    private const EXPONENTS = [
        // No minor unit: the amount is a whole number of the currency.
        'BIF' => 0,
        'CLP' => 0,
        'DJF' => 0,
        'GNF' => 0,
        'ISK' => 0,
        'JPY' => 0,
        'KMF' => 0,
        'KRW' => 0,
        'PYG' => 0,
        'RWF' => 0,
        'UGX' => 0,
        'UYI' => 0,
        'VND' => 0,
        'VUV' => 0,
        'XAF' => 0,
        'XOF' => 0,
        'XPF' => 0,
        // Three decimals: a thousandth of the major unit.
        'BHD' => 3,
        'IQD' => 3,
        'JOD' => 3,
        'KWD' => 3,
        'LYD' => 3,
        'OMR' => 3,
        'TND' => 3,
        // Four decimals.
        'CLF' => 4,
        'UYW' => 4,
    ];

    /**
     * How many decimal places this currency's minor unit has.
     */
    public static function exponent(string $currency): int
    {
        return self::EXPONENTS[strtoupper(trim($currency))] ?? 2;
    }

    /**
     * How many minor units make one major unit: 100 for EGP, 1000 for KWD,
     * 1 for JPY.
     */
    public static function factor(string $currency): int
    {
        return 10 ** self::exponent($currency);
    }
}
