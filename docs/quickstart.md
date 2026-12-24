# Quickstart

A short guide from zero to a first payment. Full details live in the [README](../README.md). Arabic version: [docs/ar/quickstart.md](ar/quickstart.md).

> **This is an EXPERIMENTAL pre-release.** What was run against a real provider is **Kashier** (hosted checkout and a refund) and **Paymob** (session creation and the signed redirect HMAC) only. Geidea and Fawry are tested against recorded payloads, and the manual driver is exercised by the test suite. Do not take real money until you have tried it yourself.

## 1. Install

```bash
composer require elbanbydev/paykit
php artisan paykit:install --gateway=paymob
```

`paykit:install` publishes the config, offers to create the tables, and prints the env block for that gateway plus the callback URL to register with it. The package ships no default keys and no test accounts.

## 2. Configure

In `.env`, fill in the gateway you have an account with. Paymob example:

```env
PAYKIT_GATEWAY=paymob
PAYMOB_SECRET_KEY=sk_test_...
PAYMOB_PUBLIC_KEY=pk_test_...
PAYMOB_HMAC_SECRET=...
PAYMOB_INTEGRATION_IDS=5123456
PAYMOB_NOTIFICATION_URL=https://your-app.test/paykit/webhooks/paymob
PAYMOB_REDIRECTION_URL=https://your-app.test/checkout/done
```

Each gateway has its own section in `config/paykit.php` with exactly what it needs. Before the first payment, run:

```bash
php artisan paykit:check
```

It prints one line per driver: `ok`, or `missing` with the key and its environment variable. It also warns about unsafe setups (plain-HTTP URLs, a volatile idempotency or webhook dedupe cache store, receipts on a public disk, a webhook route with no throttle).

## 3. First payment

```php
use Paykit\Data\Customer;
use Paykit\Data\Money;
use Paykit\Data\PaymentRequest;
use Paykit\Facades\Paykit;

$session = Paykit::createPayment(new PaymentRequest(
    reference: 'ORDER-1042',
    amount: Money::of('250.00', 'EGP'),   // stored as 25000 piastres
    customer: new Customer(
        firstName: 'Ahmed',
        lastName: 'Ali',
        phone: '+201000000000',
    ),
    idempotencyKey: 'order-1042-attempt-1',
));

return redirect()->away($session->checkoutUrl);
```

- `Money` stores integer minor units: EGP 250.00 is 25000 piastres.
- `PaymentSession` carries `orderId` and `checkoutUrl`. Store the reference and the order id with your order; they come back in the callback.
- Retrying with the same `idempotencyKey` returns the same session; the gateway is not called twice.

Want proof your keys really work? `php artisan paykit:smoke` starts one real payment on the gateway (it only reserves a payment page; no money moves at this step).

## 4. Callbacks

The package registers `POST /paykit/webhooks/{gateway}` itself (the path is configurable via `paykit.webhooks.path`). Point the gateway's `notification_url` at it.

**No callback is read before its signature checks out.** A wrong signature is refused, not guessed. Duplicates are filtered: one transaction reaches your code once. And a callback older than one already processed will not move the order backwards.

Listen for the result through events:

```php
use Illuminate\Support\Facades\Event;
use Paykit\Events\PaymentSucceeded;

Event::listen(function (PaymentSucceeded $event) {
    $event->event->reference;        // 'ORDER-1042'
    $event->event->amount->minor;    // 25000
    $event->event->transactionId;    // the gateway's transaction id
});
```

- `Paykit\Events\PaymentSucceeded` - the payment succeeded.
- `Paykit\Events\PaymentFailed` - the payment failed or was rejected.

**Compare the amount before you fulfil.** `$event->event->matchesAmount(new Money($order->total_minor, $order->currency))` checks the amount and the currency against your own order. A callback for a different order's amount passes the signature; it does not pass this. Paykit stores no orders, so nobody else can make that comparison for you.

The `redirection_url` the customer lands on is **not signed** and anyone can open it: never update an order from it; state changes come only from the verified webhook.

## 5. Refunds

A refund goes through the same driver that took the payment, addressed by the id that driver gave you: the transaction id from the callback, or the order id from the session.

```php
use Paykit\Data\Money;
use Paykit\Data\RefundRequest;

// The whole payment: no amount.
$result = Paykit::refund(RefundRequest::forTransaction($event->event->transactionId));

// Part of it: an amount, in minor units, and the same currency.
$result = Paykit::refund(RefundRequest::forTransaction(
    $event->event->transactionId,
    Money::of('50.00', 'EGP'),
));

$result->succeeded();   // done at the gateway
$result->pending();     // accepted, and the gateway confirms later
```

- **No amount means the whole payment.** A partial refund needs an amount, and Paykit does not cap it for you: a gateway refuses one larger than what is left of the payment, and that refusal comes back as a `GatewayException` carrying the gateway's own message.
- **Many gateways refund asynchronously.** `pending()` is a real answer, not a failure: the gateway acknowledges the refund and confirms it later, and the confirmation arrives as `PaymentRefunded` on the webhook. Treat a pending refund as neither done nor failed.
- **Not every driver can refund.** `Paykit::refund()` throws `UnsupportedOperationException` for a driver that cannot, rather than pretending. The driver table in the [README](../README.md) says which ones can, and the manual driver is not one of them - reversing an approved transfer is outside what it does.

## 6. Vodafone Cash and InstaPay (the manual driver)

No Egyptian wallet publishes a merchant API, so this driver does the manual part properly:

1. `Paykit::createPayment($request->withMethod('vodafone_cash'), 'manual')` returns a **reference** nobody can guess, the receiving account (wallet number or InstaPay handle) and the amount; show them to the customer.
2. The customer transfers the exact amount and uploads a receipt photo to the proof route.
3. Someone on your team reviews in the **panel** (`/paykit/manual/panel`) and approves or rejects. Approval raises the same `PaymentSucceeded` the gateways raise.

This driver needs its two tables. `paykit:install` creates them, and `php artisan migrate` does the same thing by hand - the service provider loads the package's migrations itself. Publish them (`--tag=paykit-migrations`) only if you want to change them.

The panel is **closed by default**: its routes register only when `panel.ability` names a Gate ability, and every request must pass that ability. Defining the gate is not enough - you have to name it too:

```php
Gate::define('manage-payments', fn ($user) => $user->is_admin);
```

```env
PAYKIT_MANUAL_PANEL_ABILITY=manage-payments
```

Leave it empty and the panel routes are not registered at all, which is the failure that looks like a 404 with no explanation. `php artisan paykit:install --gateway=manual` prints the same warning.

Nobody can change an amount from a form, and receipts sit on a private disk, never on a public URL.

## 7. If anything is unclear

- Every driver and every setting: [README](../README.md).
- Exact sandbox results per gateway: [sandboxes.md](sandboxes.md).
- Problems this package has actually met: [troubleshooting.md](troubleshooting.md).
- Security review and tried attacks: [threat-model.md](threat-model.md) and [security-audit.md](security-audit.md).
