<?php

declare(strict_types=1);

use Paykit\Support\Currency;

it('knows the currencies that are not two-decimal', function (string $code, int $exponent) {
    expect(Currency::exponent($code))->toBe($exponent);
})->with([
    'Egyptian pound' => ['EGP', 2],
    'US dollar' => ['USD', 2],
    'Saudi riyal' => ['SAR', 2],
    'Kuwaiti dinar' => ['KWD', 3],
    'Bahraini dinar' => ['BHD', 3],
    'Omani rial' => ['OMR', 3],
    'Jordanian dinar' => ['JOD', 3],
    'Japanese yen' => ['JPY', 0],
    'South Korean won' => ['KRW', 0],
    'Chilean peso' => ['CLP', 0],
    'Vietnamese dong' => ['VND', 0],
    'a code it has never seen' => ['ZZZ', 2],
]);

it('reads a lowercase code the same way as an uppercase one', function () {
    expect(Currency::exponent('kwd'))->toBe(3)
        ->and(Currency::factor('kwd'))->toBe(1000);
});

it('says how many minor units make one major unit', function () {
    expect(Currency::factor('EGP'))->toBe(100)
        ->and(Currency::factor('KWD'))->toBe(1000)
        ->and(Currency::factor('JPY'))->toBe(1);
});
