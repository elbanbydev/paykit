<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->configFile = config_path('paykit.php');

    if (is_file($this->configFile)) {
        unlink($this->configFile);
    }
});

afterEach(function () {
    if (is_file($this->configFile)) {
        unlink($this->configFile);
    }
});

it('publishes the config and prints the keys the chosen gateway needs', function () {
    $this->artisan('paykit:install', ['--gateway' => 'stripe', '--no-migrate' => true])
        ->expectsOutputToContain('PAYKIT_GATEWAY=stripe')
        ->expectsOutputToContain('STRIPE_SECRET_KEY=')
        ->expectsOutputToContain('STRIPE_WEBHOOK_SECRET=')
        ->expectsOutputToContain('/paykit/webhooks/stripe')
        ->expectsOutputToContain('php artisan paykit:check')
        ->assertExitCode(0);

    expect(is_file($this->configFile))->toBeTrue();
});

it('leaves a published config alone unless forced', function () {
    file_put_contents($this->configFile, '<?php return ["mine" => true];');

    $this->artisan('paykit:install', ['--no-migrate' => true])
        ->expectsOutputToContain('already exists')
        ->assertExitCode(0);

    expect((string) file_get_contents($this->configFile))->toBe('<?php return ["mine" => true];');
});

it('overwrites the config when forced', function () {
    file_put_contents($this->configFile, '<?php return ["mine" => true];');

    $this->artisan('paykit:install', ['--force' => true, '--no-migrate' => true])
        ->assertExitCode(0);

    expect((string) file_get_contents($this->configFile))->toContain("'drivers'");
});

it('refuses a gateway it does not ship', function () {
    $this->artisan('paykit:install', ['--gateway' => 'not-a-gateway'])
        ->expectsOutputToContain('is not a driver Paykit ships')
        ->assertExitCode(1);

    expect(is_file($this->configFile))->toBeFalse();
});

it('prints the migrate command instead of running it when asked to', function () {
    $this->artisan('paykit:install', ['--no-migrate' => true])
        ->expectsOutputToContain('run php artisan migrate')
        ->assertExitCode(0);

    expect(Schema::hasTable('paykit_manual_payments'))->toBeFalse();
});

it('creates the manual-transfer tables when the question is answered yes', function () {
    $this->artisan('paykit:install')
        ->expectsConfirmation('Create the manual-transfer tables now (php artisan migrate)?', 'yes')
        ->expectsOutputToContain('tables: created')
        ->assertExitCode(0);

    expect(Schema::hasTable('paykit_manual_payments'))->toBeTrue()
        ->and(Schema::hasTable('paykit_manual_events'))->toBeTrue();
});

it('skips migrations in production and says the command instead', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $this->artisan('paykit:install')
        ->expectsOutputToContain('php artisan migrate --force')
        ->assertExitCode(0);

    expect(Schema::hasTable('paykit_manual_payments'))->toBeFalse();
});

it('prints the manual transfer variables and the panel warning', function () {
    $this->artisan('paykit:install', ['--gateway' => 'manual', '--no-migrate' => true])
        ->expectsOutputToContain('PAYKIT_VODAFONE_CASH_NUMBER=')
        ->expectsOutputToContain('PAYKIT_INSTAPAY_HANDLE=')
        ->expectsOutputToContain('PAYKIT_MANUAL_PANEL_ABILITY')
        ->assertExitCode(0);
});
