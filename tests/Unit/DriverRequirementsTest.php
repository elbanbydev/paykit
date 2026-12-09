<?php

declare(strict_types=1);

use Paykit\Console\DriverRequirements;

it('lists every gateway class the package ships', function () {
    $root = dirname(__DIR__, 2).'/src/Gateways';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
    $offenders = [];

    foreach ($files as $file) {
        if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }

        if (! str_ends_with($file->getFilename(), 'Gateway.php')) {
            continue;
        }

        $contents = (string) file_get_contents($file->getPathname());

        if (preg_match("/public const (?:string )?NAME = '([a-z0-9_]+)'/", $contents, $matches) !== 1) {
            continue;
        }

        if (! DriverRequirements::knows($matches[1])) {
            $offenders[] = $file->getFilename().' ('.$matches[1].')';
        }
    }

    expect($offenders)->toBe([]);
});

it('names an environment variable for every key it asks for', function () {
    $missing = [];

    foreach (DriverRequirements::KEYS as $driver => $keys) {
        foreach ($keys as $key) {
            if (! isset(DriverRequirements::ENV[$driver][$key])) {
                $missing[] = $driver.'.'.$key;
            }
        }
    }

    expect($missing)->toBe([]);
});

it('labels a missing key with the variable to set', function () {
    expect(DriverRequirements::missing('stripe', ['secret_key' => 'sk_test', 'webhook_secret' => null]))
        ->toBe(['webhook_secret (STRIPE_WEBHOOK_SECRET)']);
});

it('asks the manual driver for no keys', function () {
    expect(DriverRequirements::knows('manual'))->toBeTrue()
        ->and(DriverRequirements::missing('manual', []))->toBe([]);
});
