<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Paykit\Data\Customer;
use Paykit\Data\Money;
use Paykit\Data\PaymentRequest;
use Paykit\Exceptions\GatewayException;
use Paykit\Facades\Paykit;

/**
 * One idempotency key means one payment per gateway, not one payment in the
 * package. A merchant whose first gateway fails retries the same order on a
 * second one, reusing the key on purpose; handing back the first gateway's
 * session there means no payment at all through the gateway they asked for.
 */
function scopeRequest(): PaymentRequest
{
    return new PaymentRequest(
        reference: 'ORDER-1042',
        amount: Money::of('250.00', 'EGP'),
        customer: new Customer(firstName: 'Ahmed', lastName: 'Elbanby', phone: '+201070645696', email: 'ahmed@example.com'),
        description: 'Pro plan',
        idempotencyKey: 'order-1042-attempt-1',
    );
}

it('treats the same idempotency key on a second gateway as a separate payment', function () {
    Http::fake([
        'accept.paymob.com/*' => Http::response($this->fixture('paymob/intention-created.json'), 201),
        'api.stripe.com/*' => Http::response($this->fixture('stripe/checkout-session-created.json'), 200),
    ]);

    $paymob = Paykit::createPayment(scopeRequest(), 'paymob');
    $stripe = Paykit::createPayment(scopeRequest(), 'stripe');

    expect($paymob->gateway)->toBe('paymob')
        ->and($stripe->gateway)->toBe('stripe')
        ->and($stripe->checkoutUrl)->not->toBe($paymob->checkoutUrl);

    // One call to each gateway: the second gateway is not answered with the
    // first one's session, and it is not skipped either.
    Http::assertSentCount(2);
});

it('still reuses the session for the same key on the same gateway', function () {
    Http::fake([
        'accept.paymob.com/*' => Http::response($this->fixture('paymob/intention-created.json'), 201),
    ]);

    $first = Paykit::createPayment(scopeRequest(), 'paymob');
    $second = Paykit::createPayment(scopeRequest(), 'paymob');

    expect($second->clientSecret)->toBe($first->clientSecret);
    Http::assertSentCount(1);
});

it('keeps the two gateways apart even when the first one failed and released its claim', function () {
    Http::fake([
        'accept.paymob.com/*' => Http::response(['message' => 'gateway down'], 500),
        'api.stripe.com/*' => Http::response($this->fixture('stripe/checkout-session-created.json'), 200),
    ]);

    expect(fn () => Paykit::createPayment(scopeRequest(), 'paymob'))->toThrow(GatewayException::class);

    $stripe = Paykit::createPayment(scopeRequest(), 'stripe');

    expect($stripe->gateway)->toBe('stripe');
});
