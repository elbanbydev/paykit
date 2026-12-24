<?php

declare(strict_types=1);

/**
 * The quickstart is the page someone follows to take their first payment. It
 * taught install, configure, create and callbacks, and then jumped straight to
 * the manual driver: refunds - the next thing a shop actually needs - were not
 * there at all, and the manual panel section defined the Gate ability without
 * saying it also has to be named in config, which leaves the panel routes
 * unregistered and the merchant staring at a 404.
 *
 * These tests fail if either step goes missing again.
 */
it('documents refunds, not just taking money', function (string $page) {
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$page);

    expect($text)->toContain('RefundRequest')
        ->and($text)->toContain('pending()');
})->with(['docs/quickstart.md']);

it('documents refunds in the Arabic quickstart too', function () {
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/docs/ar/quickstart.md');

    expect($text)->toContain('RefundRequest');
});

it('says the panel ability has to be named, not only defined', function (string $page) {
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$page);

    expect($text)->toContain('PAYKIT_MANUAL_PANEL_ABILITY');
})->with(['docs/quickstart.md', 'docs/ar/quickstart.md']);
