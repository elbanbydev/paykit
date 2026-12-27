<?php

declare(strict_types=1);
use Paykit\Console\CheckCommand;
use Paykit\Console\DriverRequirements;
use Paykit\PaykitManager;

it('passes when every configured driver has its keys', function () {
    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('Every configured driver has the keys it needs.');
});

it('fails and names the env variable when a configured driver is missing a key', function () {
    config()->set('paykit.drivers.fawry.secure_key', null);

    $this->artisan('paykit:check')
        ->assertExitCode(1)
        ->expectsOutputToContain('FAWRY_SECURE_KEY');
});

it('fails when the default gateway has no keys at all', function () {
    config()->set('paykit.drivers.paymob', []);

    $this->artisan('paykit:check')->assertExitCode(1);
});

it('reports a driver nobody configured without failing the command', function () {
    config()->set('paykit.drivers.fawry', []);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('not configured');
});

it('warns when a gateway URL is not HTTPS without failing the command', function () {
    config()->set('paykit.drivers.fawry.base_url', 'http://www.atfawry.com');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('not HTTPS');
});

it('warns when idempotency sits on a volatile cache store', function () {
    config()->set('cache.stores.volatile', ['driver' => 'array']);
    config()->set('paykit.idempotency.store', 'volatile');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('second payment');
});

it('warns when manual receipts would land on the public disk', function () {
    config()->set('paykit.drivers.manual.proof.disk', 'public');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('public');
});

it('warns when production would receive callbacks over plain HTTP', function () {
    config()->set('app.url', 'http://shop.example');
    app()->detectEnvironment(static fn (): string => 'production');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('APP_URL is not HTTPS');
});
it('says the webhook log is off by default', function () {
    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('webhook log: off');
});

it('names the webhook log channel when the log is on', function () {
    config()->set('paykit.webhooks.log.enabled', true);
    config()->set('paykit.webhooks.log.channel', 'stack');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('webhook log: on, channel stack');
});

it('knows every driver it ships, whichever one is the default', function () {
    foreach (DriverRequirements::names() as $driver) {
        config()->set('paykit.default', $driver);

        Artisan::call('paykit:check');

        expect(Artisan::output())
            ->not->toContain('not one of the drivers Paykit ships');
    }
});

it('checks a driver added after 0.2.0 as the default gateway', function () {
    config()->set('paykit.default', 'stripe');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('Every configured driver has the keys it needs.');
});

it('names the env variable for a non-Egyptian driver that is missing a key', function () {
    config()->set('paykit.default', 'adyen');
    config()->set('paykit.drivers.adyen.hmac_key', null);

    $this->artisan('paykit:check')
        ->assertExitCode(1)
        ->expectsOutputToContain('ADYEN_HMAC_KEY');
});

it('asks the manual driver for no keys', function () {
    config()->set('paykit.default', 'manual');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('no keys needed');
});

it('warns when the webhook route has no throttle', function () {
    config()->set('paykit.webhooks.enabled', true);
    config()->set('paykit.webhooks.middleware', []);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('no throttle middleware');
});

it('stays quiet about throttling when the webhook route has one', function () {
    config()->set('paykit.webhooks.enabled', true);
    config()->set('paykit.webhooks.middleware', ['throttle:120,1']);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->doesntExpectOutputToContain('no throttle middleware');
});

it('stays quiet about throttling when webhooks are disabled', function () {
    config()->set('paykit.webhooks.enabled', false);
    config()->set('paykit.webhooks.middleware', []);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->doesntExpectOutputToContain('no throttle middleware');
});

it('warns when webhook deduplication sits on a volatile cache store', function () {
    config()->set('cache.stores.volatile', ['driver' => 'array']);
    config()->set('paykit.webhooks.store', 'volatile');
    config()->set('paykit.webhooks.deduplicate', true);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('Webhook deduplication and ordering use the [volatile] cache store');
});

it('stays quiet about webhook deduplication on a persistent store', function () {
    config()->set('cache.stores.durable', ['driver' => 'database']);
    config()->set('paykit.webhooks.store', 'durable');

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->doesntExpectOutputToContain('Webhook deduplication and ordering use');
});

it('stays quiet about webhook deduplication when both guards are off', function () {
    config()->set('cache.stores.volatile', ['driver' => 'array']);
    config()->set('paykit.webhooks.store', 'volatile');
    config()->set('paykit.webhooks.deduplicate', false);
    config()->set('paykit.webhooks.ordering', false);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->doesntExpectOutputToContain('Webhook deduplication and ordering use');
});

it('warns when the manual panel runs without CSRF middleware', function () {
    config()->set('paykit.drivers.manual.enabled', true);
    config()->set('paykit.drivers.manual.panel.enabled', true);
    config()->set('paykit.drivers.manual.panel.ability', 'manage-payments');
    config()->set('paykit.drivers.manual.panel.middleware', ['api']);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->expectsOutputToContain('carry no CSRF token');
});

it('stays quiet when the manual panel keeps the web group', function () {
    config()->set('paykit.drivers.manual.enabled', true);
    config()->set('paykit.drivers.manual.panel.enabled', true);
    config()->set('paykit.drivers.manual.panel.ability', 'manage-payments');
    config()->set('paykit.drivers.manual.panel.middleware', ['web']);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->doesntExpectOutputToContain('carry no CSRF token');
});

it('stays quiet about panel CSRF when no ability is named', function () {
    config()->set('paykit.drivers.manual.enabled', true);
    config()->set('paykit.drivers.manual.panel.enabled', true);
    config()->set('paykit.drivers.manual.panel.ability', null);
    config()->set('paykit.drivers.manual.panel.middleware', ['api']);

    $this->artisan('paykit:check')
        ->assertExitCode(0)
        ->doesntExpectOutputToContain('carry no CSRF token');
});

/**
 * A warning a merchant cannot act on is noise. These are added one at a time,
 * by different sessions, so nothing has ever read them as a set - and two of
 * them named the problem without naming the setting to change.
 *
 * @return list<string>
 */
function paykitAllCheckWarnings(): array
{
    config()->set('paykit.drivers.fawry.base_url', 'http://www.atfawry.com');
    config()->set('app.url', 'http://shop.example');
    app()->detectEnvironment(static fn (): string => 'production');

    config()->set('paykit.webhooks.enabled', true);
    config()->set('paykit.webhooks.middleware', []);
    config()->set('paykit.webhooks.store', 'volatile');

    config()->set('paykit.idempotency.enabled', true);
    config()->set('paykit.idempotency.store', 'volatile');

    config()->set('cache.stores.volatile', ['driver' => 'array']);

    config()->set('paykit.drivers.manual.enabled', true);
    config()->set('paykit.drivers.manual.proof.disk', 'public');
    config()->set('paykit.drivers.manual.panel.enabled', true);
    config()->set('paykit.drivers.manual.panel.ability', 'manage-payments');
    config()->set('paykit.drivers.manual.panel.middleware', ['api']);

    $command = new CheckCommand;
    $command->setLaravel(app());

    $warnings = (new ReflectionMethod($command, 'warnings'))->invoke($command, app(PaykitManager::class));

    return array_values($warnings);
}

it('fires every warning it has when everything is wrong at once', function () {
    expect(paykitAllCheckWarnings())->toHaveCount(7);
});

it('names the setting to change in every warning', function () {
    $unactionable = [];

    foreach (paykitAllCheckWarnings() as $warning) {
        if (! str_contains($warning, 'paykit.') && ! str_contains($warning, 'APP_URL')) {
            $unactionable[] = $warning;
        }
    }

    expect($unactionable)->toBe([]);
});
