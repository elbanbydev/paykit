<?php

declare(strict_types=1);

use Paykit\Data\Money;
use Paykit\Exceptions\InvalidPaymentRequestException;

it('keeps amounts in the smallest currency unit', function () {
    expect(Money::minor(25050, 'EGP')->toMinor())->toBe(25050)
        ->and(Money::minor(25050, 'EGP')->toMajor())->toBe(250.5);
});

it('reads major units exactly, without float drift', function (int|float|string $input, int $expected) {
    expect(Money::of($input, 'EGP')->minor)->toBe($expected);
})->with([
    'integer' => [250, 25000],
    'one decimal' => ['19.9', 1990],
    'two decimals' => ['19.99', 1999],
    'float' => [0.1 + 0.2, 30],
    'zero' => [0, 0],
]);

it('rejects negative amounts', function () {
    new Money(-1);
})->throws(InvalidPaymentRequestException::class);

it('rejects currencies that are not ISO 4217 codes', function () {
    new Money(100, 'egp');
})->throws(InvalidPaymentRequestException::class);

it('refuses text that is not a number', function () {
    Money::of('12,50');
})->throws(InvalidPaymentRequestException::class);

it('formats for humans and for JSON', function () {
    $money = Money::minor(123450, 'EGP');

    expect($money->format())->toBe('1,234.50 EGP')
        ->and((string) $money)->toBe('1,234.50 EGP')
        ->and($money->jsonSerialize())->toBe(['amount' => 123450, 'currency' => 'EGP']);
});

it('compares amounts by value and currency', function () {
    expect(Money::minor(100)->equals(Money::minor(100)))->toBeTrue()
        ->and(Money::minor(100)->equals(Money::minor(100, 'USD')))->toBeFalse()
        ->and(Money::minor(100)->equals(Money::minor(101)))->toBeFalse();
});

it('reads a three-decimal currency at its own scale', function () {
    // 1.5 KWD is 1500 fils. Reading it as 150 is a payment for a tenth of
    // the money, which is what a fixed two-decimal assumption does.
    expect(Money::of('1.5', 'KWD')->minor)->toBe(1500)
        ->and(Money::of('1.500', 'KWD')->minor)->toBe(1500)
        ->and(Money::of('0.001', 'KWD')->minor)->toBe(1)
        ->and(Money::of('250.505', 'KWD')->minor)->toBe(250505)
        ->and(Money::of('1.5', 'KWD')->toDecimalString())->toBe('1.500')
        ->and(Money::minor(250505, 'KWD')->toDecimalString())->toBe('250.505')
        ->and(Money::minor(250505, 'KWD')->format())->toBe('250.505 KWD');
});

it('keeps a three-decimal amount in minor units when built from minor units', function () {
    // The documented contract is "smallest unit": 250500 fils is 250.500 KWD.
    expect(Money::minor(250500, 'KWD')->toMajor())->toBe(250.5)
        ->and(Money::minor(250500, 'KWD')->toDecimalString())->toBe('250.500');
});

it('reads a currency with no minor unit as whole units', function () {
    expect(Money::of('1000', 'JPY')->minor)->toBe(1000)
        ->and(Money::of('1000', 'JPY')->toDecimalString())->toBe('1000')
        ->and(Money::of('1000.00', 'JPY')->minor)->toBe(1000)
        ->and(Money::minor(1000, 'JPY')->toMajor())->toBe(1000.0)
        ->and(Money::minor(1000, 'JPY')->format())->toBe('1,000 JPY');
});

it('refuses more decimals than the currency has instead of rounding them away', function () {
    // Silently rounding here is how a payment becomes a different amount.
    Money::of('1.2345', 'KWD');
})->throws(InvalidPaymentRequestException::class);

it('refuses a fraction of a currency that has no minor unit', function () {
    Money::of('1000.50', 'JPY');
})->throws(InvalidPaymentRequestException::class);

it('still refuses more than two decimals in a two-decimal currency', function () {
    Money::of('19.999', 'EGP');
})->throws(InvalidPaymentRequestException::class);
