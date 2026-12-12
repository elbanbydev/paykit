<?php

declare(strict_types=1);

namespace Paykit\Data;

use JsonSerializable;
use Paykit\Exceptions\InvalidPaymentRequestException;
use Paykit\Support\Currency;

/**
 * An amount held in the currency's smallest unit (piastres for EGP, fils for
 * KWD, and the whole unit for JPY), the way gateways expect it.
 *
 * The number of decimals is the currency's, not a fixed two: a KWD amount has
 * three and a yen amount has none. Reading "1.5" as 150 when the gateway wants
 * 1500 fils is a payment for ten times the money, so every conversion here
 * goes through Currency's ISO 4217 table.
 */
final readonly class Money implements JsonSerializable
{
    public function __construct(
        public int $minor,
        public string $currency = 'EGP',
    ) {
        if ($minor < 0) {
            throw new InvalidPaymentRequestException('An amount cannot be negative.');
        }

        if (preg_match('/^[A-Z]{3}$/', $currency) !== 1) {
            throw new InvalidPaymentRequestException(sprintf('Currency [%s] must be a 3-letter ISO 4217 code.', $currency));
        }
    }

    public static function minor(int $minor, string $currency = 'EGP'): self
    {
        return new self($minor, $currency);
    }

    /**
     * Build an amount from major units, e.g. Money::of('250.50', 'EGP'),
     * Money::of('1.250', 'KWD'), or Money::of('1000', 'JPY').
     */
    public static function of(int|float|string $amount, string $currency = 'EGP'): self
    {
        $exponent = Currency::exponent($currency);

        $value = trim(is_float($amount) ? number_format($amount, $exponent, '.', '') : (string) $amount);

        // A currency with no minor unit takes whole units only; a trailing
        // ".00" is accepted because applications store amounts that way.
        $pattern = $exponent === 0
            ? '/^(\d+)(?:\.0+)?$/'
            : '/^(\d+)(?:\.(\d{1,'.$exponent.'}))?$/';

        if (preg_match($pattern, $value, $matches) !== 1) {
            throw new InvalidPaymentRequestException(sprintf(
                'Cannot read [%s] as a major-unit %s amount: it takes at most %d decimal place(s).',
                $value,
                strtoupper($currency),
                $exponent,
            ));
        }

        // Twelve digits of major units is 999,999,999,999.99, far past any
        // real payment and still inside a 64-bit integer in minor units.
        // Anything longer is rejected instead of silently overflowing.
        if (strlen($matches[1]) > 12) {
            throw new InvalidPaymentRequestException(sprintf('Cannot read [%s] as a major-unit amount: it is too large.', $value));
        }

        $factor = Currency::factor($currency);
        $minor = ((int) $matches[1]) * $factor + (int) str_pad($matches[2] ?? '', $exponent, '0');

        return new self($minor, $currency);
    }

    public function toMinor(): int
    {
        return $this->minor;
    }

    public function toMajor(): float
    {
        return $this->minor / Currency::factor($this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor && $this->currency === $other->currency;
    }

    /**
     * The amount in major units as a plain decimal string, e.g. "250.00",
     * "1.500" for KWD, "1000" for JPY. Gateways that take decimals get this
     * instead of a float.
     */
    public function toDecimalString(): string
    {
        $exponent = Currency::exponent($this->currency);

        if ($exponent === 0) {
            return (string) $this->minor;
        }

        $factor = Currency::factor($this->currency);

        return sprintf('%d.%0'.$exponent.'d', intdiv($this->minor, $factor), $this->minor % $factor);
    }

    public function format(): string
    {
        return number_format($this->toMajor(), Currency::exponent($this->currency), '.', ',').' '.$this->currency;
    }

    /**
     * @return array{amount: int, currency: string}
     */
    public function jsonSerialize(): array
    {
        return ['amount' => $this->minor, 'currency' => $this->currency];
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
