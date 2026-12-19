<?php

declare(strict_types=1);

/**
 * Every page in docs/ has an Arabic counterpart in docs/ar/, and the two have
 * to be able to find each other. Nothing enforced either half: a page could be
 * added in one language alone, and five of the seven English pages had no link
 * to their Arabic version at all until Dec 19, 2026 - a reader of the English
 * troubleshooting page had no way to reach the Arabic one.
 *
 * docs/ar/README.md is the Arabic mirror of the root README, so it is paired
 * with that file instead of a page in docs/.
 */
function paykitDocsPageNames(): array
{
    $root = dirname(__DIR__, 2).'/docs';

    $english = array_map(
        fn (string $file): string => basename($file, '.md'),
        glob($root.'/*.md') ?: [],
    );

    $arabic = array_map(
        fn (string $file): string => basename($file, '.md'),
        glob($root.'/ar/*.md') ?: [],
    );

    $english = array_values(array_diff($english, ['README']));
    $arabic = array_values(array_diff($arabic, ['README']));

    sort($english);
    sort($arabic);

    return [$english, $arabic];
}

it('has an Arabic page for every English page and the other way round', function () {
    [$english, $arabic] = paykitDocsPageNames();

    expect($english)->not->toBe([])
        ->and($arabic)->toBe($english);
});

it('links each English page to its Arabic version', function (string $page) {
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/docs/'.$page.'.md');

    expect($text)->toContain('ar/'.$page.'.md');
})->with(fn (): array => paykitDocsPageNames()[0]);

it('links each Arabic page back to its English version', function (string $page) {
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/docs/ar/'.$page.'.md');

    expect($text)->toContain('../'.$page.'.md');
})->with(fn (): array => paykitDocsPageNames()[1]);

it('links the two READMEs to each other', function () {
    $root = dirname(__DIR__, 2);

    expect((string) file_get_contents($root.'/README.md'))->toContain('docs/ar/README.md')
        ->and((string) file_get_contents($root.'/docs/ar/README.md'))->toContain('../../README.md');
});
