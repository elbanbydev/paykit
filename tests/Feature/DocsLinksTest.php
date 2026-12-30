<?php

declare(strict_types=1);

/**
 * Documentation links rot quietly. On Dec 29, 2026 the troubleshooting page
 * sent anyone debugging a failing Paymob HMAC to `docs/sandboxes.md` for "the
 * exact field list" - the file existed, the section did not - and nothing
 * noticed for weeks, because nothing checked.
 *
 * These tests walk every markdown file a reader can open and check that what
 * it points at is there: relative links resolve to a real file, `#anchor`
 * links resolve to a real heading in the target, and backticked `.md` paths
 * name a file that exists.
 */
function paykitMarkdownFiles(): array
{
    $root = dirname(__DIR__, 2);

    $files = [$root.'/README.md', $root.'/CHANGELOG.md'];

    foreach (['/docs/*.md', '/docs/ar/*.md'] as $pattern) {
        foreach (glob($root.$pattern) ?: [] as $file) {
            $files[] = $file;
        }
    }

    sort($files);

    return $files;
}

/**
 * The text of a file with fenced code blocks removed, so an example snippet
 * cannot be mistaken for a link.
 */
function paykitMarkdownProse(string $file): string
{
    $lines = file($file, FILE_IGNORE_NEW_LINES);

    if ($lines === false) {
        throw new RuntimeException('Could not read '.$file);
    }

    $prose = '';
    $fenced = false;

    foreach ($lines as $line) {
        if (str_starts_with(trim($line), '```')) {
            $fenced = ! $fenced;

            continue;
        }

        if (! $fenced) {
            $prose .= $line."\n";
        }
    }

    return $prose;
}

/**
 * GitHub's heading anchor: lower-cased, punctuation dropped, spaces to
 * hyphens. Close enough for the headings this repository writes.
 */
function paykitAnchor(string $heading): string
{
    $slug = mb_strtolower(trim($heading));
    $slug = str_replace('`', '', $slug);
    $slug = preg_replace('/[^\p{L}\p{N}\s_-]/u', '', $slug) ?? '';
    $slug = preg_replace('/\s+/u', '-', trim($slug)) ?? '';

    return $slug;
}

/**
 * @return list<string>
 */
function paykitAnchorsIn(string $file): array
{
    $text = (string) file_get_contents($file);

    preg_match_all('/^#{1,6}\s+(.+)$/mu', $text, $matches);

    return array_map('paykitAnchor', $matches[1]);
}

it('links only to files that exist', function () {
    $root = dirname(__DIR__, 2);
    $broken = [];

    foreach (paykitMarkdownFiles() as $file) {
        $prose = paykitMarkdownProse($file);

        preg_match_all('/\[[^\]]*\]\(([^)\s]+)\)/u', $prose, $matches);

        foreach ($matches[1] as $target) {
            if (preg_match('#^(https?:|mailto:|tel:)#', $target) === 1) {
                continue;
            }

            $path = explode('#', $target)[0];

            if ($path === '') {
                continue;
            }

            $resolved = str_starts_with($path, '/')
                ? $root.$path
                : dirname($file).'/'.$path;

            if (! file_exists((string) realpath($resolved)) && ! file_exists($resolved)) {
                $broken[] = str_replace($root.'/', '', $file).' -> '.$target;
            }
        }
    }

    expect($broken)->toBe([]);
});

it('links only to anchors that exist', function () {
    $broken = [];

    foreach (paykitMarkdownFiles() as $file) {
        $prose = paykitMarkdownProse($file);

        preg_match_all('/\[[^\]]*\]\(([^)\s]+#[^)\s]+)\)/u', $prose, $matches);

        foreach ($matches[1] as $target) {
            [$path, $fragment] = explode('#', $target, 2);

            $resolved = $path === ''
                ? $file
                : (str_starts_with($path, '/') ? dirname(__DIR__, 2).$path : dirname($file).'/'.$path);

            if (! is_file($resolved) || ! str_ends_with($resolved, '.md')) {
                continue;
            }

            if (! in_array($fragment, paykitAnchorsIn($resolved), true)) {
                $broken[] = str_replace(dirname(__DIR__, 2).'/', '', $file).' -> '.$target;
            }
        }
    }

    expect($broken)->toBe([]);
});

it('names only markdown files that exist when it writes a path in backticks', function () {
    $root = dirname(__DIR__, 2);
    $broken = [];

    foreach (paykitMarkdownFiles() as $file) {
        preg_match_all('/`([A-Za-z0-9_.\/-]+\.md)`/u', paykitMarkdownProse($file), $matches);

        foreach ($matches[1] as $target) {
            $candidates = [dirname($file).'/'.$target, $root.'/'.$target];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    continue 2;
                }
            }

            $broken[] = str_replace($root.'/', '', $file).' -> `'.$target.'`';
        }
    }

    expect($broken)->toBe([]);
});
