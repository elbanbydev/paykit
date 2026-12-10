<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Paykit\Console\DriverRequirements;

/**
 * paykit:smoke builds a payment request and hands it to whichever driver the
 * merchant names. A driver that cannot handle the generic request (no currency
 * in its config, a required field it wants back, a manual flow that needs a
 * method) must say so and exit non-zero - never throw past the command and
 * never print a stack trace at a merchant.
 */
it('never crashes on paykit:smoke for any driver it ships', function () {
    Http::fake(['*' => Http::response([], 200)]);

    $crashes = [];

    foreach (DriverRequirements::names() as $driver) {
        try {
            Artisan::call('paykit:smoke', ['--gateway' => $driver]);
            $output = Artisan::output();
        } catch (Throwable $exception) {
            $crashes[] = $driver.': '.$exception::class.' - '.$exception->getMessage();

            continue;
        }

        if (str_contains($output, 'Stack trace')) {
            $crashes[] = $driver.': printed a stack trace';
        }
    }

    expect($crashes)->toBe([]);
});
