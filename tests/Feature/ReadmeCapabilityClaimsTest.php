<?php

declare(strict_types=1);

use Paykit\Console\DriverRequirements;
use Paykit\Contracts\SupportsCapture;
use Paykit\Contracts\SupportsRefunds;
use Paykit\Contracts\SupportsVoids;
use Paykit\PaykitManager;

/**
 * The driver table's Refund / void and Capture columns are the only place a
 * merchant learns whether they can reverse a payment or take the money in two
 * steps. The code answers that question directly: a driver implements
 * SupportsRefunds, SupportsVoids or SupportsCapture, or it does not. These
 * tests hold the table to the code in both directions, in both languages.
 *
 * What they cannot check: the words a driver uses to describe how a refund or
 * a capture behaves. They check that a driver which supports a capability does
 * not say it does not, and that a driver which does not support one says so.
 */
const PAYKIT_NO_REFUND_MARKERS = ['not implemented', 'not wrapped', 'not applicable'];
const PAYKIT_NO_REFUND_MARKERS_AR = ['مش مدعوم', 'مش ملفوف', 'مش متغلّف', 'مش منطبق'];

const PAYKIT_NO_CAPTURE_MARKERS = ['not implemented', 'not documented', 'not wrapped', 'not applicable', 'none:', 'no capture:'];
const PAYKIT_NO_CAPTURE_MARKERS_AR = ['مش مدعوم', 'مش موثّق', 'مش ملفوف', 'مش متغلّف', 'مش منطبق', 'مفيش'];

/**
 * @return array<string, array{name: string, refund_void: string, capture: string}>
 */
function paykitReadmeCapabilityCells(string $relative): array
{
    $path = dirname(__DIR__, 2).'/'.$relative;
    $lines = file($path, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        throw new RuntimeException('Could not read '.$path);
    }

    $cells = [];
    $inTable = false;

    foreach ($lines as $line) {
        if (str_starts_with($line, '## ')) {
            $inTable = str_contains($line, 'Supported gateways') || str_contains($line, 'البوابات المدعومة');

            continue;
        }

        if (! $inTable || ! str_starts_with($line, '|')) {
            continue;
        }

        if (preg_match("/Paykit::gateway\('([a-z0-9_]+)'\)/", $line, $match) !== 1) {
            continue;
        }

        $row = array_map('trim', explode('|', trim($line, '| ')));

        $cells[$match[1]] = ['name' => $row[0], 'refund_void' => $row[3], 'capture' => $row[4]];
    }

    return $cells;
}

/**
 * @return array<string, array{refunds: bool, voids: bool, capture: bool}>
 */
function paykitDriverCapabilities(): array
{
    $paykit = app(PaykitManager::class);

    $capabilities = [];

    foreach (DriverRequirements::names() as $name) {
        $driver = $paykit->gateway($name);

        $capabilities[$name] = [
            'refunds' => $driver instanceof SupportsRefunds,
            'voids' => $driver instanceof SupportsVoids,
            'capture' => $driver instanceof SupportsCapture,
        ];
    }

    return $capabilities;
}

/**
 * @param  list<string>  $markers
 */
function paykitSaysNo(string $cell, array $markers): bool
{
    foreach ($markers as $marker) {
        if (str_contains($cell, $marker)) {
            return true;
        }
    }

    return false;
}

it('marks refund and void support in the table the way the driver declares it', function (string $readme, array $noMarkers) {
    $cells = paykitReadmeCapabilityCells($readme);
    $capabilities = paykitDriverCapabilities();

    $wrong = [];

    foreach ($capabilities as $driver => $supports) {
        $cell = $cells[$driver]['refund_void'];
        $saysNo = paykitSaysNo($cell, $noMarkers);
        $hasAny = $supports['refunds'] || $supports['voids'];

        if ($hasAny && $saysNo) {
            $wrong[] = $driver.': supports refunds/voids but the table says it does not';
        }

        if (! $hasAny && ! $saysNo) {
            $wrong[] = $driver.': supports neither refunds nor voids but the table does not say so';
        }
    }

    expect($wrong)->toBe([]);
})->with([
    'english' => ['README.md', PAYKIT_NO_REFUND_MARKERS],
    'arabic' => ['docs/ar/README.md', PAYKIT_NO_REFUND_MARKERS_AR],
]);

it('marks capture support in the table the way the driver declares it', function (string $readme, array $noMarkers) {
    $cells = paykitReadmeCapabilityCells($readme);
    $capabilities = paykitDriverCapabilities();

    $wrong = [];

    foreach ($capabilities as $driver => $supports) {
        $cell = $cells[$driver]['capture'];
        $saysNo = paykitSaysNo($cell, $noMarkers);

        if ($supports['capture'] && $saysNo) {
            $wrong[] = $driver.': implements SupportsCapture but the table says it does not';
        }

        if (! $supports['capture'] && ! $saysNo) {
            $wrong[] = $driver.': does not implement SupportsCapture but the table does not say so';
        }
    }

    expect($wrong)->toBe([]);
})->with([
    'english' => ['README.md', PAYKIT_NO_CAPTURE_MARKERS],
    'arabic' => ['docs/ar/README.md', PAYKIT_NO_CAPTURE_MARKERS_AR],
]);

/**
 * The table's Capture column and the prose that explains capture disagreed
 * until Dec 25, 2026: the column said Paymob, PayPal and Tabby, while the
 * Capture section said "Paymob is the only driver that documents it" and that
 * "every other driver refuses ... Kashier, Fawry and Geidea" - three drivers
 * named as if they were all the rest. A merchant on PayPal would read the
 * section and conclude capture was not available to them.
 *
 * This holds the prose to the same contracts the column is held to.
 */
function paykitReadmeSection(string $relative, string $heading): string
{
    $lines = file(dirname(__DIR__, 2).'/'.$relative, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        throw new RuntimeException('Could not read '.$relative);
    }

    $text = '';
    $inside = false;

    foreach ($lines as $line) {
        if (! $inside) {
            if (str_starts_with($line, $heading)) {
                $inside = true;
            }

            continue;
        }

        if (str_starts_with($line, '## ')) {
            break;
        }

        $text .= $line."\n";
    }

    return $text;
}

it('names every driver that can capture in the section that explains capture', function (string $readme, string $heading) {
    $section = paykitReadmeSection($readme, $heading);
    $rows = paykitReadmeCapabilityCells($readme);
    $capabilities = paykitDriverCapabilities();

    expect($section)->not->toBe('');

    foreach ($capabilities as $driver => $supports) {
        if (! $supports['capture']) {
            continue;
        }

        $name = trim(preg_replace('/\s*\(.*\)$/u', '', str_replace('**', '', $rows[$driver]['name'])) ?? '');

        expect($section)->toContain($name);
    }
})->with([
    'english' => ['README.md', '### Capture'],
    'arabic' => ['docs/ar/README.md', '### الكابتشر'],
]);
