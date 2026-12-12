<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Paykit\Data\Customer;
use Paykit\Data\Money;
use Paykit\Data\PaymentRequest;
use Paykit\Facades\Paykit;

/**
 * A currency's minor unit is not always a hundredth, and getting it wrong is a
 * payment for ten or a hundred times the money. These tests follow one amount
 * of each shape all the way to the gateway's wire format.
 */
uses(RefreshDatabase::class);

function scaleRequest(string $reference, Money $amount): PaymentRequest
{
    return new PaymentRequest(
        reference: $reference,
        amount: $amount,
        customer: new Customer(firstName: 'Ahmed', lastName: 'Elbanby', phone: '+201070645696', email: 'ahmed@example.com'),
        description: 'Pro plan',
    );
}

it('sends a yen amount to stripe as whole yen, not hundredths', function () {
    Http::fake([
        'api.stripe.com/*' => Http::response($this->fixture('stripe/checkout-session-created.json'), 200),
    ]);

    // ¥1,000 is 1,000 minor units for Stripe. A two-decimal assumption sends
    // 100,000 and charges the customer a hundred times the price.
    Paykit::gateway('stripe')->createPayment(scaleRequest('ORDER-JPY', Money::of('1000', 'JPY')));

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.stripe.com/v1/checkout/sessions'
            && $request['line_items'][0]['price_data']['currency'] === 'jpy'
            && $request['line_items'][0]['price_data']['unit_amount'] === 1000;
    });
});

it('sends a fils amount to tap with its third decimal', function () {
    Http::fake([
        'api.tap.payments/*' => Http::response($this->fixture('tap/charge-created.json'), 200),
    ]);

    Paykit::gateway('tap')->createPayment(scaleRequest('ORDER-KWD', Money::of('1.500', 'KWD')));

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.tap.payments/v2/charges'
            && $request['currency'] === 'KWD'
            && (float) $request['amount'] === 1.5;
    });
});

it('sends the same fils amount whether it was built from major or minor units', function () {
    Http::fake([
        'api.tap.payments/*' => Http::response($this->fixture('tap/charge-created.json'), 200),
    ]);

    // The documented way to build from the smallest unit. 1500 fils is
    // 1.500 KWD; a two-decimal reading would send 15.00 KWD.
    Paykit::gateway('tap')->createPayment(scaleRequest('ORDER-KWD-2', Money::minor(1500, 'KWD')));

    Http::assertSent(function (Request $request) {
        return (float) $request['amount'] === 1.5 && $request['currency'] === 'KWD';
    });
});

it('sends a fils amount to myfatoorah with three decimals', function () {
    Http::fake([
        'apitest.myfatoorah.com/*' => Http::response($this->fixture('myfatoorah/send-payment.json'), 200),
    ]);

    Paykit::gateway('myfatoorah')->createPayment(scaleRequest('ORDER-KWD-3', Money::minor(250500, 'KWD')));

    Http::assertSent(function (Request $request) {
        return $request['DisplayCurrencyIso'] === 'KWD'
            && (float) $request['InvoiceValue'] === 250.5;
    });
});

it('labels a manual payment in the currency it was opened in', function () {
    $session = Paykit::createPayment(scaleRequest('ORDER-KWD-4', Money::of('250.500', 'KWD')), 'manual');

    expect($session->raw['amount'])->toBe('250.500 KWD');
});

it('reports a manual payment of a whole-unit currency without decimals', function () {
    $session = Paykit::createPayment(scaleRequest('ORDER-JPY-2', Money::of('1000', 'JPY')), 'manual');

    expect($session->raw['amount'])->toBe('1000 JPY');
});
