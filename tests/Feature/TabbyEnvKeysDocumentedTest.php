<?php

declare(strict_types=1);

/**
 * Tabby was the last money-relevant driver section checked line by line against
 * its gateway, on Dec 31, 2026. The section was accurate about everything it
 * said and silent about three things a merchant meets on the first payment: the
 * buyer fields createPayment() refuses without, the session Tabby's pre-scoring
 * rejects before any page exists, and the order lines it always sends with tax
 * and shipping at zero.
 *
 * The env block is a hand-kept list, and hand-kept lists drift, so this walks
 * config/paykit.php instead of trusting the page: every TABBY_ key the config
 * reads has to appear in the Tabby section of both READMEs.
 */
function paykitTabbyConfigEnvKeys(): array
{
    $config = (string) file_get_contents(dirname(__DIR__, 2).'/config/paykit.php');

    $start = strpos($config, "'tabby' => [");
    $end = $start === false ? false : strpos($config, "'payu' => [", $start);

    if ($start === false || $end === false) {
        throw new RuntimeException('Could not find the tabby block in config/paykit.php');
    }

    preg_match_all("/env\('(TABBY_[A-Z0-9_]+)'/", substr($config, $start, $end - $start), $matches);

    $keys = array_values(array_unique($matches[1]));
    sort($keys);

    return $keys;
}

function paykitReadmeDriverSection(string $page, string $driver): string
{
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$page);

    $start = strpos($text, '## '.$driver."\n");

    if ($start === false) {
        throw new RuntimeException('No "## '.$driver.'" section in '.$page);
    }

    $end = strpos($text, "\n## ", $start + 3);

    return $end === false ? substr($text, $start) : substr($text, $start, $end - $start);
}

it('documents every Tabby setting the config reads', function (string $page) {
    $section = paykitReadmeDriverSection($page, 'Tabby');
    $keys = paykitTabbyConfigEnvKeys();

    expect($keys)->toContain('TABBY_SECRET_KEY');

    $missing = array_values(array_filter($keys, fn (string $key): bool => ! str_contains($section, $key)));

    expect($missing)->toBe([]);
})->with(['README.md', 'docs/ar/README.md']);

it('names the buyer fields createPayment refuses without', function () {
    $gateway = (string) file_get_contents(dirname(__DIR__, 2).'/src/Gateways/Tabby/TabbyGateway.php');

    preg_match_all("/Tabby needs the buyer\\\\'s ([a-z ]+)\./", $gateway, $matches);

    $fields = array_map('trim', $matches[1]);

    expect($fields)->toBe(['name', 'email', 'mobile number']);

    $section = paykitReadmeDriverSection('README.md', 'Tabby');

    foreach ($fields as $field) {
        expect($section)->toContain($field);
    }
});

it('says Tabby can decline before a checkout page exists', function (string $page) {
    $gateway = (string) file_get_contents(dirname(__DIR__, 2).'/src/Gateways/Tabby/TabbyGateway.php');

    expect($gateway)->toContain('rejected');

    $section = paykitReadmeDriverSection($page, 'Tabby');

    expect($section)->toContain('GatewayException')
        ->and($section)->toContain('rejected');
})->with(['README.md', 'docs/ar/README.md']);
