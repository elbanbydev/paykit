<?php

declare(strict_types=1);

use Paykit\Console\DriverRequirements;

/**
 * The driver table in the README is the first thing a merchant reads and the
 * only place that says which drivers exist. The drivers are code; the table is
 * kept by hand, and hand-kept lists in this package have drifted from the code
 * before - `paykit:check`'s key table missed 19 of the 27 drivers for eight
 * releases. These tests fail when the table and the code disagree, in either
 * direction, and when the English and Arabic tables stop matching each other.
 */
function paykitReadmeDriverKeys(string $path): array
{
    $lines = file($path, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        throw new RuntimeException('Could not read '.$path);
    }

    $keys = [];
    $inTable = false;

    foreach ($lines as $line) {
        if (str_starts_with($line, '## ')) {
            $inTable = str_contains($line, 'Supported gateways') || str_contains($line, 'البوابات المدعومة');

            continue;
        }

        if (! $inTable || ! str_starts_with($line, '|')) {
            continue;
        }

        if (preg_match_all("/Paykit::gateway\('([a-z0-9_]+)'\)/", $line, $matches) > 0) {
            foreach ($matches[1] as $key) {
                $keys[] = $key;
            }
        }
    }

    return $keys;
}

function paykitReadmePath(string $relative): string
{
    return dirname(__DIR__, 2).'/'.$relative;
}

it('lists every driver it ships in the README driver table', function (string $readme) {
    $keys = paykitReadmeDriverKeys(paykitReadmePath($readme));
    $shipped = DriverRequirements::names();

    sort($keys);
    sort($shipped);

    expect($keys)->toBe($shipped);
})->with(['README.md', 'docs/ar/README.md']);

it('gives each driver exactly one row in the README driver table', function (string $readme) {
    $keys = paykitReadmeDriverKeys(paykitReadmePath($readme));

    expect(array_count_values($keys))->each->toBe(1);
})->with(['README.md', 'docs/ar/README.md']);

/**
 * The prose says the count in three places, one of them in words. Adding or
 * removing a driver without touching them leaves a README that contradicts
 * itself two paragraphs apart.
 */
function paykitNumberWord(int $count): string
{
    $tens = [20 => 'Twenty', 30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty'];
    $ones = [
        1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five',
        6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine',
    ];

    if ($count % 10 === 0) {
        return $tens[$count];
    }

    return $tens[$count - $count % 10].'-'.$ones[$count % 10];
}

it('states the driver count it actually ships wherever the README states it', function () {
    $count = count(DriverRequirements::names());
    $english = (string) file_get_contents(paykitReadmePath('README.md'));
    $arabic = (string) file_get_contents(paykitReadmePath('docs/ar/README.md'));

    expect($english)
        ->toContain(paykitNumberWord($count).' drivers so far')
        ->toContain('all '.$count.' of them')
        ->and($arabic)->toContain('الـ '.$count.' كلهم');
});

it('keeps the English and Arabic driver tables in step', function () {
    $english = paykitReadmeDriverKeys(paykitReadmePath('README.md'));
    $arabic = paykitReadmeDriverKeys(paykitReadmePath('docs/ar/README.md'));

    sort($english);
    sort($arabic);

    expect($arabic)->toBe($english);
});
