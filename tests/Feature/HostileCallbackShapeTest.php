<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Paykit\Events\WebhookReceived;

/**
 * Every gateway route, every hostile shape a stranger can post at it.
 *
 * The interesting failure is not a refusal, it is a 500: Laravel turns an
 * uncaught TypeError into a stack trace in the log and a retry from the
 * gateway, and a callback body is attacker-controlled. So the rule this test
 * pins is narrow and total - whatever arrives, the answer is a 4xx and no
 * event is dispatched.
 */
dataset('gateways', [
    'adyen', 'checkoutcom', 'fawry', 'flutterwave', 'geidea', 'hyperpay', 'kashier', 'klarna',
    'mercadopago', 'mollie', 'moyasar', 'myfatoorah', 'paymob', 'paypal', 'paystack', 'paytabs',
    'payu', 'razorpay', 'square', 'stripe', 'tabby', 'tamara', 'tap', 'telr', 'viva', 'xendit',
]);

/**
 * @return array<string, array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, string>}>
 */
function hostileShapes(): array
{
    return [
        'empty body' => [[], [], []],
        'a body that is not a callback' => [['hello' => 'world'], [], []],
        'the signature as an array in the query' => [
            ['secret' => ['a'], 'hmac' => ['a'], 'tamaraToken' => ['a']],
            ['hmac' => ['a'], 'secret' => ['a'], 'tamaraToken' => ['a'], 'data.id' => ['x']],
            [],
        ],
        'the signature as a header' => [[], [], ['x-signature' => 'a', 'signature' => 'a', 'verif-hash' => 'a']],
        'nulls where values belong' => [['id' => null, 'status' => null, 'amount' => null, 'obj' => null], [], []],
        'arrays where scalars belong' => [['obj' => ['id' => ['x']], 'data' => ['id' => ['y']], 'status' => ['z']], [], []],
    ];
}

it('answers a hostile callback with a 4xx, never a 500', function (string $gateway) {
    Event::fake([WebhookReceived::class]);
    Http::fake(['*' => Http::response(['error' => 'nope'], 500)]);

    foreach (hostileShapes() as $label => [$payload, $query, $headers]) {
        $url = '/paykit/webhooks/'.$gateway.($query === [] ? '' : '?'.http_build_query($query));

        $response = $this->postJson($url, $payload, $headers);

        expect($response->status())
            ->toBeLessThan(500, $gateway.' / '.$label.' answered '.$response->status().': '.$response->getContent())
            ->toBeGreaterThanOrEqual(400, $gateway.' / '.$label.' was not refused');
    }

    Event::assertNotDispatched(WebhookReceived::class);
})->with('gateways');
