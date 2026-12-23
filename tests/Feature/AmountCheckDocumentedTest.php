<?php

declare(strict_types=1);

/**
 * The package cannot police the amount: it stores no orders, so the comparison
 * with the merchant's own order is the one check only the application can
 * make. `matchesAmount()` exists for exactly that, and until Dec 23, 2026 it
 * was mentioned in the security audit and nowhere else - not in the README's
 * callback section, not in the quickstart, in neither language. A merchant
 * copying the callback example would mark an order paid without ever comparing
 * the amount.
 *
 * These tests fail if a rewrite drops the advice again.
 */
it('tells the reader to compare the amount, in every page that shows a callback', function (string $page) {
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$page);

    expect($text)->toContain('matchesAmount');
})->with([
    'README.md',
    'docs/ar/README.md',
    'docs/quickstart.md',
    'docs/ar/quickstart.md',
]);
