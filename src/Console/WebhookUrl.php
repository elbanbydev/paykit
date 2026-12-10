<?php

declare(strict_types=1);

namespace Paykit\Console;

use Throwable;

/**
 * The URL a gateway should call, resolved once so every command that prints it
 * prints the same thing.
 */
final class WebhookUrl
{
    public static function for(string $gateway): string
    {
        if (! (bool) config('paykit.webhooks.enabled', true)) {
            return '(webhooks are disabled in paykit.webhooks.enabled)';
        }

        try {
            return route('paykit.webhook', ['gateway' => $gateway]);
        } catch (Throwable) {
            $path = (string) config('paykit.webhooks.path', 'paykit/webhooks/{gateway}');

            return '/'.ltrim(str_replace('{gateway}', $gateway, $path), '/');
        }
    }
}
