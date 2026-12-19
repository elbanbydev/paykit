# Commands

Five commands ship with the package. Each one is registered by the service provider, so none of them needs adding to your `Kernel.php`. Arabic version: [docs/ar/commands.md](ar/commands.md).

## `php artisan paykit:install`

Takes a fresh install to the point where it is ready for keys.

```bash
php artisan paykit:install --gateway=paymob
```

| Flag | What it does |
| --- | --- |
| `--gateway=` | The driver you are starting with. Defaults to `paykit.default`. Checked against the drivers Paykit ships before anything is written. |
| `--no-migrate` | Never run migrations, print the command instead. |
| `--force` | Overwrite an existing `config/paykit.php`. Without it, an existing file is left alone. |

It publishes the config, offers to create the manual-transfer tables (it asks first, and never runs migrations on its own in production), and prints the environment block for the gateway you named plus the callback URL to register with it. It never writes to `.env` and never prints a key.

Run it once, after `composer require`.

## `php artisan paykit:check`

Prints one row per driver - all 27 of them - saying whether its keys are there: `ok`, `missing` with the key and the environment variable to set, `not configured` for a driver you never filled in, or `no keys needed` for manual transfers. It also prints whether the webhook route is enabled, at which path, and whether the webhook log is on.

No flags. Exits non-zero when the default gateway is incomplete, which makes it usable as a deploy step. It reads configuration and changes nothing; it cannot tell you whether a key is *correct*.

Run it after filling in keys, and after every config change.

## `php artisan paykit:smoke`

Starts one payment through a driver to prove its keys work, then leaves it there - it does not complete the payment.

```bash
php artisan paykit:smoke --gateway=kashier --amount=1.00 --method=card
```

| Flag | What it does |
| --- | --- |
| `--gateway=` | The driver to test. Defaults to `paykit.default`. |
| `--amount=` | What to ask for, in the driver's currency. Defaults to `1.00`. |
| `--method=` | The payment method, where a driver offers several (`card`, `wallet`). |

It prints the gateway's own answer, and warns when the configured host is not obviously a sandbox. Exits non-zero when the gateway rejects the request, with the gateway's message rather than a stack trace.

Run it after `paykit:check` passes, and whenever a key rotates.

## `php artisan paykit:manual:expire`

Closes manual payments whose window has passed and raises `PaymentFailed` for each. A payment already waiting on a human (`awaiting_review`) is left alone unless `paykit.drivers.manual.expire_awaiting_review` is on.

No flags. Prints how many it expired. Safe to run repeatedly.

Schedule it, for example every five minutes:

```php
$schedule->command('paykit:manual:expire')->everyFiveMinutes();
```

## `php artisan paykit:manual:prune-proofs`

Deletes stored transfer receipts for manual payments that were already decided, once they are older than a given age.

```bash
php artisan paykit:manual:prune-proofs --days=30
```

| Flag | What it does |
| --- | --- |
| `--days=` | Delete receipts of payments decided at least this many days ago. Defaults to `30`; anything below `1` is refused. |

This deletes files and cannot be undone. It never touches a payment that is still open, and it does not delete the payment rows themselves.

Schedule it daily, and check that `paykit.drivers.manual.proof.disk` is a private disk before you do - `paykit:check` warns when it is not.

## Exit codes

Every command returns `0` when it did what it was asked and `1` when it did not: a missing key, a gateway that refused, a config that could not be published. None of them exits `0` on a failure it can see, so any of them can gate a deploy.
