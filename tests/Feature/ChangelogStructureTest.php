<?php

declare(strict_types=1);

/**
 * The changelog is the first page a merchant reads when a new version appears,
 * and by Dec 31, 2026 it had two `## [Unreleased]` headings and, in fifteen
 * released sections, a placeholder line saying there was nothing to report
 * sitting above real entries. The placeholder is meant to say "no entries yet"
 * and was never removed when the entries arrived, so released sections read as
 * if nothing shipped.
 */
function paykitChangelogSections(): array
{
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/CHANGELOG.md');

    $sections = [];
    $current = null;

    foreach (preg_split('/\R/', $text) as $line) {
        if (str_starts_with($line, '## ')) {
            $current = trim(substr($line, 3));
            $sections[] = ['heading' => $current, 'lines' => []];

            continue;
        }

        if ($current !== null) {
            $sections[count($sections) - 1]['lines'][] = $line;
        }
    }

    return $sections;
}

function paykitChangelogHasPlaceholder(array $lines): bool
{
    foreach ($lines as $line) {
        if (trim($line) === 'Nothing yet.') {
            return true;
        }
    }

    return false;
}

it('has exactly one Unreleased heading', function () {
    $headings = array_map(fn (array $section): string => $section['heading'], paykitChangelogSections());

    expect(array_count_values($headings)['[Unreleased]'] ?? 0)->toBe(1);
});

it('never has a placeholder above real entries, and never an empty section with no placeholder', function () {
    $problems = [];

    foreach (paykitChangelogSections() as $section) {
        $body = implode("\n", $section['lines']);
        $hasEntries = (bool) preg_match('/^### /m', $body);
        $hasPlaceholder = paykitChangelogHasPlaceholder($section['lines']);

        if ($hasEntries && $hasPlaceholder) {
            $problems[] = $section['heading'].' has entries and still says there are none';
        }

        if (! $hasEntries && ! $hasPlaceholder) {
            $problems[] = $section['heading'].' has neither entries nor a placeholder';
        }
    }

    expect($problems)->toBe([]);
});

it('lists released versions newest first, once each', function () {
    $versions = [];

    foreach (paykitChangelogSections() as $section) {
        if (preg_match('/^\[(\d+)\.(\d+)\.(\d+)\]/', $section['heading'], $match) === 1) {
            $versions[] = [(int) $match[1], (int) $match[2], (int) $match[3]];
        }
    }

    expect($versions)->not->toBe([]);

    $duplicates = array_diff_assoc(
        array_map(fn (array $v): string => implode('.', $v), $versions),
        array_unique(array_map(fn (array $v): string => implode('.', $v), $versions)),
    );

    expect(array_values($duplicates))->toBe([]);

    $sorted = $versions;
    usort($sorted, fn (array $a, array $b): int => $b <=> $a);

    expect($versions)->toBe($sorted);
});
