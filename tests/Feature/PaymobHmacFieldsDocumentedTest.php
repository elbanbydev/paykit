<?php

declare(strict_types=1);

use Paykit\Gateways\Paymob\PaymobSignature;

/**
 * The troubleshooting page sends anyone debugging a failing Paymob HMAC to
 * sandboxes.md for "the exact field list" - and until Dec 29, 2026 that page
 * had no field list at all. The list is a real debugging aid: one field out of
 * order, or Paymob's own "error_occured" spelled correctly, and the digest
 * never matches.
 *
 * These tests hold the documented list to PaymobSignature::FIELDS, in order.
 */
function paykitDocumentedPaymobFields(string $page): array
{
    $text = (string) file_get_contents(dirname(__DIR__, 2).'/'.$page);

    if (preg_match('/```\s*\n(amount_cents[^\n]+)\n```/', $text, $match) !== 1) {
        throw new RuntimeException('No Paymob field list found in '.$page);
    }

    return array_map('trim', explode(',', $match[1]));
}

it('documents the Paymob signed fields in the order the driver signs them', function (string $page) {
    expect(paykitDocumentedPaymobFields($page))->toBe(PaymobSignature::FIELDS);
})->with(['docs/sandboxes.md', 'docs/ar/sandboxes.md']);
