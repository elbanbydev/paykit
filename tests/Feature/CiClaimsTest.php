<?php

declare(strict_types=1);

/**
 * The README makes two claims about CI that a reader takes as fact: which PHP
 * versions the package is tested on, and which checks run where. Both drifted
 * once already - the README still said "the same three checks on PHP 8.2, 8.3,
 * 8.4 and 8.5" after the formatting check moved out of the version matrix into
 * a job of its own in 0.7.3.
 *
 * These tests read .github/workflows/ci.yml and hold the prose to it.
 *
 * @return array{versions: list<string>, jobs: array<string, string>}
 */
function paykitCiWorkflow(): array
{
    $path = dirname(__DIR__, 2).'/.github/workflows/ci.yml';
    $contents = (string) file_get_contents($path);
    $lines = explode("\n", $contents);

    if (preg_match('/php:\s*\[([^\]]+)\]/', $contents, $matrix) !== 1) {
        throw new RuntimeException('No PHP matrix found in ci.yml');
    }

    $versions = array_map(
        fn (string $version): string => trim($version, " '\""),
        explode(',', $matrix[1]),
    );

    $jobs = [];
    $current = null;

    foreach ($lines as $line) {
        if (preg_match('/^ {2}([a-z][a-z0-9-]*):\s*$/', $line, $name) === 1) {
            $current = $name[1];
            $jobs[$current] = '';

            continue;
        }

        if ($current !== null) {
            $jobs[$current] .= $line."\n";
        }
    }

    return ['versions' => array_values($versions), 'jobs' => $jobs];
}

it('tests on exactly the PHP versions the README names', function (string $readme) {
    ['versions' => $versions] = paykitCiWorkflow();
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$readme);

    expect($versions)->not->toBe([])
        ->and($text)->toContain('PHP '.$versions[0]);

    // The list is written once with the prefix - "PHP 8.2, 8.3, 8.4 and 8.5"
    // in English, "PHP 8.2 و8.3 و8.4 و8.5" in Arabic - so only the first
    // carries "PHP".
    foreach (array_slice($versions, 1) as $version) {
        expect($text)->toContain($version);
    }
})->with(['README.md', 'docs/ar/README.md']);

it('runs the formatting check in one job, outside the version matrix', function () {
    ['jobs' => $jobs] = paykitCiWorkflow();

    $pintJobs = array_keys(array_filter(
        $jobs,
        fn (string $body): bool => str_contains($body, 'pint'),
    ));

    expect($pintJobs)->toHaveCount(1);

    $job = $jobs[$pintJobs[0]];

    expect($job)->toContain('pint --test')
        ->and($job)->not->toContain('matrix.php');
});

it('audits the resolved dependency set on every push, and says so', function (string $readme) {
    ['jobs' => $jobs] = paykitCiWorkflow();

    $auditJobs = array_keys(array_filter(
        $jobs,
        fn (string $body): bool => str_contains($body, 'composer audit'),
    ));

    expect($auditJobs)->toHaveCount(1);

    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$readme);

    expect($text)->toContain('composer audit');
})->with(['README.md', 'docs/ar/README.md']);

it('runs the suite and static analysis on every matrix version', function () {
    ['jobs' => $jobs] = paykitCiWorkflow();

    $matrixJob = null;

    foreach ($jobs as $body) {
        if (str_contains($body, 'matrix.php')) {
            $matrixJob = $body;
        }
    }

    expect($matrixJob)->not->toBeNull()
        ->and($matrixJob)->toContain('vendor/bin/pest')
        ->and($matrixJob)->toContain('phpstan');
});
