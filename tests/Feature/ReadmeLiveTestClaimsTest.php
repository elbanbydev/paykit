<?php

declare(strict_types=1);

use Paykit\Console\DriverRequirements;

/**
 * "Kashier and Paymob are the only drivers that ran against a real provider"
 * is the most load-bearing claim in this README: a merchant deciding whether
 * to take money through a driver needs it to be true. It is also the easiest
 * claim to break by accident - someone adds a driver, copies a row, and the
 * package starts implying a live run that never happened.
 *
 * These tests pin the claim in both directions. The table's notes column says
 * which drivers are live-tested and which are not, the intro sentence names
 * the live ones, and nothing else is allowed to claim a live run.
 */
const PAYKIT_LIVE_DRIVERS = ['kashier', 'paymob'];

const PAYKIT_LIVE_MARKER = 'run against the real service in test mode';
const PAYKIT_FIXTURE_MARKER = 'fixture-tested only, no live run yet';
const PAYKIT_SUITE_MARKER = 'exercised by the test suite only';

const PAYKIT_LIVE_MARKER_AR = 'متجرب على الخدمة الحقيقية في وضع التجربة';
const PAYKIT_FIXTURE_MARKER_AR = 'متجرب على بيانات مسجلة بس لسه';
const PAYKIT_SUITE_MARKER_AR = 'متجرب بمجموعة الاختبارات بس';

/**
 * The driver table's rows, keyed by driver, with the display name and the
 * notes cell as written.
 *
 * @return array<string, array{name: string, notes: string}>
 */
function paykitReadmeRows(string $relative): array
{
    $path = dirname(__DIR__, 2).'/'.$relative;
    $lines = file($path, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        throw new RuntimeException('Could not read '.$path);
    }

    $rows = [];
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

        $cells = array_map('trim', explode('|', trim($line, '| ')));

        $rows[$match[1]] = ['name' => $cells[0], 'notes' => $cells[count($cells) - 1]];
    }

    return $rows;
}

it('states a live-testing status on every driver row', function (string $readme, array $markers) {
    $missing = [];

    foreach (paykitReadmeRows($readme) as $driver => $row) {
        $found = array_filter($markers, fn (string $marker): bool => str_contains($row['notes'], $marker));

        if (count($found) !== 1) {
            $missing[] = $driver.' ('.count($found).' status markers)';
        }
    }

    expect($missing)->toBe([]);
})->with([
    'english' => ['README.md', [PAYKIT_LIVE_MARKER, PAYKIT_FIXTURE_MARKER, PAYKIT_SUITE_MARKER]],
    'arabic' => ['docs/ar/README.md', [PAYKIT_LIVE_MARKER_AR, PAYKIT_FIXTURE_MARKER_AR, PAYKIT_SUITE_MARKER_AR]],
]);

it('claims a live run for exactly the drivers that had one', function (string $readme, string $live, string $fixture, string $suite) {
    $rows = paykitReadmeRows($readme);

    $liveTested = [];
    $notLive = [];

    foreach ($rows as $driver => $row) {
        if (str_contains($row['notes'], $live)) {
            $liveTested[] = $driver;
        } elseif (str_contains($row['notes'], $fixture) || str_contains($row['notes'], $suite)) {
            $notLive[] = $driver;
        }
    }

    sort($liveTested);
    sort($notLive);

    $expectedLive = PAYKIT_LIVE_DRIVERS;
    sort($expectedLive);

    $expectedNotLive = array_values(array_diff(DriverRequirements::names(), PAYKIT_LIVE_DRIVERS));
    sort($expectedNotLive);

    expect($liveTested)->toBe($expectedLive)
        ->and($notLive)->toBe($expectedNotLive)
        ->and(array_merge($liveTested, $notLive))->toHaveCount(count($rows));
})->with([
    'english' => ['README.md', PAYKIT_LIVE_MARKER, PAYKIT_FIXTURE_MARKER, PAYKIT_SUITE_MARKER],
    'arabic' => ['docs/ar/README.md', PAYKIT_LIVE_MARKER_AR, PAYKIT_FIXTURE_MARKER_AR, PAYKIT_SUITE_MARKER_AR],
]);

/**
 * The intro sentence is the claim a merchant actually reads, and it names the
 * live drivers in bold. Resolving those names through the table's own display
 * names keeps this test from carrying a second list of driver names.
 */
it('names exactly the live drivers in the intro sentence', function (string $readme, string $opening, string $closing, string $table) {
    $path = dirname(__DIR__, 2).'/'.$readme;
    $text = (string) file_get_contents($path);

    $start = strpos($text, $opening);
    expect($start)->not->toBeFalse();

    $end = strpos($text, $closing, (int) $start);
    expect($end)->not->toBeFalse();

    $sentence = substr($text, (int) $start, (int) $end - (int) $start);

    preg_match_all('/\*\*([^*]+)\*\*/u', $sentence, $matches);

    $rows = paykitReadmeRows($table);
    $byName = [];

    foreach ($rows as $driver => $row) {
        $name = trim(preg_replace('/\s*\(.*\)$/u', '', str_replace('**', '', $row['name'])) ?? '');
        $byName[$name] = $driver;
    }

    $named = [];

    foreach ($matches[1] as $displayName) {
        expect($byName)->toHaveKey($displayName);

        $named[] = $byName[$displayName];
    }

    sort($named);

    $expected = PAYKIT_LIVE_DRIVERS;
    sort($expected);

    expect($named)->toBe($expected);
})->with([
    'readme english' => ['README.md', 'What was run against a real provider test mode:', 'That is all.', 'README.md'],
    'readme arabic' => ['docs/ar/README.md', 'اللي اتجرب على وضع التجربة الحقيقي عند مزوّد:', 'ده كل حاجة.', 'docs/ar/README.md'],
    'quickstart english' => ['docs/quickstart.md', 'What was run against a real provider is', ' only.', 'README.md'],
    'quickstart arabic' => ['docs/ar/quickstart.md', 'اللي اتجرب على خدمة حقيقية عند مزوّد هو', 'بس.', 'docs/ar/README.md'],
]);
