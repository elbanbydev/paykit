<?php

declare(strict_types=1);

use Paykit\Support\Signature;

it('matches a signature against itself', function () {
    expect(Signature::equals('abc123', 'abc123'))->toBeTrue();
});

it('refuses a signature that differs by one byte', function () {
    expect(Signature::equals('abc123', 'abc124'))->toBeFalse();
});

it('refuses a truncated signature', function () {
    expect(Signature::equals(str_repeat('a', 64), str_repeat('a', 63)))->toBeFalse();
});

it('refuses a padded signature', function () {
    expect(Signature::equals(str_repeat('a', 64), str_repeat('a', 65)))->toBeFalse();
});

it('is case-sensitive, because a hex digest compared case-insensitively is not the same digest', function () {
    expect(Signature::equals('ABCDEF', 'abcdef'))->toBeFalse();
});

it('refuses when either side is empty', function () {
    expect(Signature::equals('', ''))->toBeFalse()
        ->and(Signature::equals('', 'abc'))->toBeFalse()
        ->and(Signature::equals('abc', ''))->toBeFalse();
});

it('survives absurdly long input without matching', function () {
    expect(Signature::equals('abc', str_repeat('a', 100_000)))->toBeFalse();
});

it('matches a long shared value exactly', function () {
    $secret = str_repeat('s3cr3t-', 500);

    expect(Signature::equals($secret, $secret))->toBeTrue();
});
