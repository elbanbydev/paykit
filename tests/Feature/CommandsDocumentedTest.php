<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;

/**
 * docs/commands.md is the only page that lists every artisan command the
 * package ships. It is kept by hand while the commands are classes, and a
 * hand-kept list in this package has drifted from the code before. These
 * tests walk src/Console, ask the console kernel what is actually registered,
 * and fail when the page and the code disagree in either direction - so a new
 * command cannot ship undocumented, and a deleted one cannot stay in the page.
 */
function paykitConsoleCommandClasses(): array
{
    $files = glob(dirname(__DIR__, 2).'/src/Console/*Command.php');

    if ($files === false) {
        throw new RuntimeException('Could not list src/Console');
    }

    $classes = [];

    foreach ($files as $file) {
        $source = (string) file_get_contents($file);

        if (preg_match('/^namespace\s+([^;]+);/m', $source, $namespace) !== 1) {
            continue;
        }

        if (preg_match('/^(?:final\s+)?class\s+(\w+)/m', $source, $class) !== 1) {
            continue;
        }

        $fqcn = trim($namespace[1]).'\\'.$class[1];

        if (! class_exists($fqcn)) {
            continue;
        }

        $classes[$fqcn] = (string) ((new ReflectionClass($fqcn))->getDefaultProperties()['signature'] ?? '');
    }

    return $classes;
}

/**
 * @return list<string>
 */
function paykitRegisteredCommands(): array
{
    $kernel = app(Kernel::class);
    $names = [];

    foreach (array_keys($kernel->all()) as $name) {
        if (str_starts_with((string) $name, 'paykit:')) {
            $names[] = (string) $name;
        }
    }

    sort($names);

    return $names;
}

function paykitDocumentedCommands(string $relative): array
{
    $path = dirname(__DIR__, 2).'/'.$relative;
    $text = (string) file_get_contents($path);

    preg_match_all('/php artisan (paykit:[a-z:-]+)/', $text, $matches);

    $names = array_values(array_unique($matches[1]));
    sort($names);

    return $names;
}

it('registers every command class in src/Console', function () {
    $registered = paykitRegisteredCommands();
    $unregistered = [];

    foreach (paykitConsoleCommandClasses() as $class => $signature) {
        $name = strtok(ltrim($signature), " \n");

        if ($name === false || $name === '') {
            $unregistered[] = $class.': no signature';

            continue;
        }

        if (! in_array($name, $registered, true)) {
            $unregistered[] = $class.' ('.$name.') is not registered with the console kernel';
        }
    }

    expect($unregistered)->toBe([]);
});

it('documents every command it registers', function (string $page) {
    $documented = paykitDocumentedCommands($page);
    $registered = paykitRegisteredCommands();

    expect($documented)->toBe($registered);
})->with(['docs/commands.md', 'docs/ar/commands.md']);

it('lists no command the package does not ship', function (string $page) {
    $registered = paykitRegisteredCommands();

    foreach (paykitDocumentedCommands($page) as $name) {
        expect($registered)->toContain($name);
    }
})->with(['docs/commands.md', 'docs/ar/commands.md']);

/**
 * Every markdown file a reader can land on, not just the two commands pages.
 * A command name in the quickstart or in troubleshooting is prose, and nothing
 * has ever checked it against the commands that exist.
 *
 * The pattern skips `elbanbydev/paykit:dev-main`, which is a package and a
 * version constraint, not a command.
 *
 * @return list<string>
 */
function paykitDocumentationFiles(): array
{
    $root = dirname(__DIR__, 2);

    $files = [$root.'/README.md'];

    foreach (['/docs/*.md', '/docs/ar/*.md'] as $pattern) {
        foreach (glob($root.$pattern) ?: [] as $file) {
            $files[] = $file;
        }
    }

    sort($files);

    return $files;
}

it('mentions no command anywhere in the docs that the package does not ship', function () {
    $registered = paykitRegisteredCommands();
    $unknown = [];
    $scanned = 0;

    foreach (paykitDocumentationFiles() as $file) {
        $text = (string) file_get_contents($file);

        if (preg_match_all('/(?<![\w\/])paykit:[a-z][a-z:-]*/', $text, $matches) === 0) {
            continue;
        }

        $scanned++;

        foreach (array_unique($matches[0]) as $token) {
            if (! in_array($token, $registered, true)) {
                $unknown[] = basename($file).': '.$token;
            }
        }
    }

    expect($scanned)->toBeGreaterThan(5)
        ->and($unknown)->toBe([]);
});
