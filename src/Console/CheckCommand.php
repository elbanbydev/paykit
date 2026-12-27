<?php

declare(strict_types=1);

namespace Paykit\Console;

use Illuminate\Console\Command;
use Paykit\PaykitManager;

/**
 * Tells a merchant, before the first payment, which driver is missing which key.
 *
 * A driver with no keys at all is reported as not configured and does not fail
 * the command; the default driver always has to be complete.
 */
final class CheckCommand extends Command
{
    protected $signature = 'paykit:check';

    protected $description = 'Check that the configured Paykit drivers have every key they need';

    public function handle(PaykitManager $paykit): int
    {
        $default = $paykit->getDefaultDriver();

        $this->line('Paykit configuration');
        $this->line('  default gateway: '.$default);

        $webhooks = (bool) config('paykit.webhooks.enabled', true);
        $path = (string) config('paykit.webhooks.path', 'paykit/webhooks/{gateway}');
        $this->line('  webhooks: '.($webhooks ? 'enabled at /'.ltrim($path, '/') : 'disabled'));
        $this->line('  webhook log: '.$this->webhookLogState());
        $this->newLine();

        if (! DriverRequirements::knows($default)) {
            $this->error(sprintf('The default gateway [%s] is not one of the drivers Paykit ships: %s.', $default, implode(', ', DriverRequirements::names())));

            return self::FAILURE;
        }

        $rows = [];
        $failures = 0;

        foreach (DriverRequirements::KEYS as $driver => $keys) {
            $config = $paykit->configuration($driver);
            $missing = DriverRequirements::missing($driver, $config);

            if ($keys === []) {
                $rows[] = [$driver, 'no keys needed', ''];

                continue;
            }

            if ($missing === []) {
                $rows[] = [$driver, 'ok', ''];

                continue;
            }

            $set = array_filter($keys, static fn (string $key): bool => DriverRequirements::filled($config[$key] ?? null));

            if ($set === [] && $driver !== $default) {
                $rows[] = [$driver, 'not configured', ''];

                continue;
            }

            $failures++;
            $rows[] = [$driver, 'missing', implode(', ', $missing)];
        }

        $this->table(['driver', 'state', 'missing'], $rows);

        foreach ($this->warnings($paykit) as $warning) {
            $this->warn($warning);
        }

        if ($failures > 0) {
            $this->error('Fix the missing keys above before taking a payment. The README lists what each driver needs.');

            return self::FAILURE;
        }

        $this->info('Every configured driver has the keys it needs.');

        return self::SUCCESS;
    }

    /**
     * Where a callback decision goes when the merchant has to find out what
     * happened to one. Shown here because it is a setting nobody looks at
     * until a callback goes missing.
     */
    private function webhookLogState(): string
    {
        $log = config('paykit.webhooks.log');
        $log = is_array($log) ? $log : [];

        if (! (bool) ($log['enabled'] ?? false)) {
            return 'off';
        }

        $channel = $log['channel'] ?? null;

        return is_string($channel) && trim($channel) !== ''
            ? 'on, channel '.trim($channel)
            : 'on, default channel';
    }

    /**
     * Things that are not missing keys but would still bite in production.
     * Warnings never fail the command; only missing keys do.
     *
     * @return list<string>
     */
    private function warnings(PaykitManager $paykit): array
    {
        $warnings = [];

        // A plain-HTTP base URL means card data and callbacks travel in clear.
        foreach (DriverRequirements::names() as $driver) {
            $config = $paykit->configuration($driver);

            foreach (['base_url', 'operation_base_url', 'callback_url'] as $key) {
                $url = $config[$key] ?? null;

                if (is_string($url) && $url !== '' && ! str_starts_with($url, 'https://')) {
                    $warnings[] = sprintf('[%s] %s is not HTTPS (%s): traffic to or from the gateway would travel unencrypted. Fix paykit.drivers.%s.%s.', $driver, $key, $url, $driver, $key);
                }
            }
        }

        // Webhooks over plain HTTP can be read and replayed by anyone on the path.
        if ((bool) config('paykit.webhooks.enabled', true) && $this->laravel->environment('production')) {
            $appUrl = config('app.url');

            if (is_string($appUrl) && $appUrl !== '' && ! str_starts_with($appUrl, 'https://')) {
                $warnings[] = sprintf('APP_URL is not HTTPS (%s) while the app is in production: gateway callbacks would arrive unencrypted.', $appUrl);
            }
        }

        // An unthrottled callback route costs a signature hash per rejected
        // request and nothing caps how many a stranger can send. The README
        // recommends a throttle; the wording here says why one can be wrong,
        // because a throttle that is too tight drops real callbacks.
        if ((bool) config('paykit.webhooks.enabled', true)) {
            $middleware = config('paykit.webhooks.middleware');
            $middleware = is_array($middleware) ? $middleware : [];

            $throttled = false;

            foreach ($middleware as $entry) {
                if (is_string($entry) && stripos($entry, 'throttle') !== false) {
                    $throttled = true;
                }
            }

            if (! $throttled) {
                $warnings[] = 'The webhook route has no throttle middleware: every rejected callback still costs a signature hash, and nothing limits how many a stranger can send. Add a throttle to paykit.webhooks.middleware if you can size it for your peak callback rate - one that is too tight drops real callbacks.';
            }
        }

        // A volatile cache store forgets idempotency keys between requests, so
        // a retried checkout would open a second payment at the gateway.
        if ((bool) config('paykit.idempotency.enabled', true)) {
            $store = config('paykit.idempotency.store');
            $store = is_string($store) && $store !== '' ? $store : (string) config('cache.default');
            $driver = config('cache.stores.'.$store.'.driver');

            if (in_array($driver, ['array', 'null'], true)) {
                $warnings[] = sprintf('Idempotency uses the [%s] cache store, which forgets keys between requests: a retried request could open a second payment. Point paykit.idempotency.store at a persistent store.', $store);
            }
        }

        // Webhook deduplication and ordering live in the same kind of store, and
        // a store that forgets between requests means neither one works: a
        // repeated callback is dispatched again, an old one overwrites newer
        // state. Same failure the idempotency warning describes, different
        // consequence.
        $webhooks = (array) config('paykit.webhooks', []);
        $dedupe = (bool) ($webhooks['deduplicate'] ?? true);
        $ordering = (bool) ($webhooks['ordering'] ?? true);

        if ((bool) ($webhooks['enabled'] ?? true) && ($dedupe || $ordering)) {
            $store = $webhooks['store'] ?? null;
            $store = is_string($store) && $store !== '' ? $store : (string) config('cache.default');
            $driver = config('cache.stores.'.$store.'.driver');

            if (in_array($driver, ['array', 'null'], true)) {
                $warnings[] = sprintf('Webhook deduplication and ordering use the [%s] cache store, which forgets between requests: a repeated callback would be dispatched again and an old one could overwrite newer state. Point paykit.webhooks.store at a persistent store.', $store);
            }
        }

        // Receipts on the public disk are downloadable by anyone who guesses the path.
        $manual = (array) config('paykit.drivers.manual', []);
        if ((bool) ($manual['enabled'] ?? true)) {
            $disk = is_array($manual['proof'] ?? null) ? ($manual['proof']['disk'] ?? 'local') : 'local';

            if ($disk === 'public') {
                $warnings[] = 'Manual payment receipts are stored on the [public] disk: customer receipts would be downloadable by URL. Point paykit.drivers.manual.proof.disk at a private disk.';
            }
        }

        // The panel's approve, reject and reopen forms are ordinary POSTs. Without
        // the web group there is no CSRF token on them, so a signed-in reviewer
        // can be made to submit one from another site - the audit lists that as
        // residual risk, and this is the half a command can see.
        if ((bool) ($manual['enabled'] ?? true)) {
            $panel = is_array($manual['panel'] ?? null) ? $manual['panel'] : [];
            $ability = $panel['ability'] ?? null;

            if ((bool) ($panel['enabled'] ?? true) && is_string($ability) && trim($ability) !== '') {
                $middleware = is_array($panel['middleware'] ?? null) ? $panel['middleware'] : ['web'];

                $protected = false;

                foreach ($middleware as $entry) {
                    if (is_string($entry) && (strtolower($entry) === 'web' || stripos($entry, 'csrf') !== false)) {
                        $protected = true;
                    }
                }

                if (! $protected) {
                    $warnings[] = sprintf('The manual panel is registered with [%s] middleware and none of it is the web group: its approve, reject and reopen forms carry no CSRF token, so a signed-in reviewer could be made to submit one from another site. Add [web] to paykit.drivers.manual.panel.middleware.', implode(', ', array_map(static fn ($entry): string => is_string($entry) ? $entry : get_debug_type($entry), $middleware)));
                }
            }
        }

        return $warnings;
    }
}
