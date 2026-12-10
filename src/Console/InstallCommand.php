<?php

declare(strict_types=1);

namespace Paykit\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Paykit\PaykitManager;

/**
 * Takes a fresh install from "composer require" to "ready for keys".
 *
 * It publishes the config, creates the manual-transfer tables, and prints the
 * exact environment block for the gateway you are starting with plus the
 * webhook URL to register in that gateway's dashboard. It never writes to
 * .env and never runs migrations in production: both are the application's
 * decisions, not the package's.
 */
final class InstallCommand extends Command
{
    protected $signature = 'paykit:install
        {--gateway= : The gateway you are starting with, defaults to paykit.default}
        {--no-migrate : Never run migrations, just print the command}
        {--force : Overwrite an existing config/paykit.php}';

    protected $description = 'Publish the config, create the tables and print the keys the chosen gateway needs';

    public function handle(PaykitManager $paykit): int
    {
        $option = $this->option('gateway');
        $gateway = is_string($option) && trim($option) !== '' ? trim($option) : $paykit->getDefaultDriver();

        if (! DriverRequirements::knows($gateway)) {
            $this->error(sprintf('[%s] is not a driver Paykit ships. Run php artisan paykit:check to see them all.', $gateway));

            return self::FAILURE;
        }

        $this->line('Paykit install');
        $this->line('  gateway: '.$gateway);
        $this->newLine();

        $this->publishConfig();
        $this->createTables();

        $this->newLine();
        $this->line('Put this in .env (the values are yours to fill):');
        $this->newLine();

        foreach ($this->envBlock($gateway) as $line) {
            $this->line('  '.$line);
        }

        $this->newLine();
        $this->line('Webhook URL to register in the '.$gateway.' dashboard:');
        $this->line('  '.WebhookUrl::for($gateway));

        if ($gateway === 'manual') {
            $this->newLine();
            $this->line('Manual transfers need one more thing: PAYKIT_MANUAL_PANEL_ABILITY must name a');
            $this->line('Gate ability you define, or the panel registers nothing. See the README,');
            $this->line('"Manual payments: Vodafone Cash and InstaPay".');
        }

        $this->newLine();
        $this->line('Next:');
        $this->line('  1. Fill the keys above, then php artisan config:clear');
        $this->line('  2. php artisan paykit:check');
        $this->line('  3. php artisan paykit:smoke --gateway='.$gateway);

        return self::SUCCESS;
    }

    private function publishConfig(): void
    {
        $target = $this->laravel->configPath('paykit.php');
        $force = (bool) $this->option('force');

        if (is_file($target) && ! $force) {
            $this->line('  config: config/paykit.php already exists, left alone (--force overwrites it)');

            return;
        }

        $exit = $this->call('vendor:publish', ['--tag' => 'paykit-config', '--force' => $force]);

        $this->line($exit === self::SUCCESS
            ? '  config: published to config/paykit.php'
            : '  config: publishing failed, see the output above');
    }

    private function createTables(): void
    {
        if (Schema::hasTable('paykit_manual_payments')) {
            $this->line('  tables: paykit_manual_payments and paykit_manual_events already exist');

            return;
        }

        if ((bool) $this->option('no-migrate')) {
            $this->line('  tables: missing, run php artisan migrate');

            return;
        }

        // Running every migration in the application is not a package's call to
        // make on a production database; say the command instead.
        if ($this->laravel->environment('production')) {
            $this->line('  tables: missing, run php artisan migrate --force (not run here: this is production)');

            return;
        }

        if (! $this->confirm('Create the manual-transfer tables now (php artisan migrate)?', true)) {
            $this->line('  tables: skipped, run php artisan migrate when you are ready');

            return;
        }

        $exit = $this->call('migrate');

        $this->line($exit === self::SUCCESS
            ? '  tables: created'
            : '  tables: the migration failed, see the output above');
    }

    /**
     * The environment lines for one gateway, in the order the driver reads
     * them. Values are left empty: they belong in .env, not in a command's
     * output where they would end up in a shell history.
     *
     * @return list<string>
     */
    private function envBlock(string $gateway): array
    {
        if ($gateway === 'manual') {
            return [
                'PAYKIT_GATEWAY=manual',
                'PAYKIT_VODAFONE_CASH_NUMBER=',
                'PAYKIT_INSTAPAY_HANDLE=',
                'PAYKIT_MANUAL_CURRENCY=EGP',
                'PAYKIT_MANUAL_PANEL_ABILITY=',
            ];
        }

        $lines = ['PAYKIT_GATEWAY='.$gateway];

        foreach (DriverRequirements::ENV[$gateway] ?? [] as $env) {
            $lines[] = $env.'=';
        }

        return $lines;
    }
}
