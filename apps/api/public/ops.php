<?php

/*
 * Deploy hook for the FTP-only shared host (no SSH), called by .github/workflows/deploy.yml.
 * It answers only requests whose X-Ops-Token header equals OPS_TOKEN in the server's .env
 * (config app.ops_token). With no token configured, or one shorter than 32 characters, it
 * answers 404 to everyone.
 *
 *   GET  ?action=fix-storage   create the storage/cache folders and the public media link
 *   GET  ?action=reset         clear every Laravel cache (config, routes, views, events)
 *   GET  ?action=pending       list migration files that have not run yet ("pending" key)
 *   POST ?action=migrate       run the listed migration files: paths=database/migrations/a.php,...
 *   POST ?action=migrate-all   run every pending migration (first install)
 *   POST ?action=seed          run the production-safe ReferenceDataSeeder (roles, permissions, lookups)
 *   POST ?action=create-admin  create the first Super Admin: email=...; prints a one-time password
 *
 * Every answer is JSON. A failure carries an "error" key and a non-200 status.
 * The deploy rewrites the two __DIR__ paths below to reach the app outside the web root.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;

header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function ops_reply(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
    exit;
}

/** @return array{command: string, exit: int, output: string} */
function ops_artisan(string $command, array $parameters = []): array
{
    $exit = Artisan::call($command, $parameters);

    return ['command' => $command, 'exit' => $exit, 'output' => trim(Artisan::output())];
}

/** @return list<array<string, mixed>> */
function ops_fix_storage(): array
{
    $folders = [
        'storage/app/private', 'storage/app/public', 'storage/app/public-media', 'storage/app/private-media',
        'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views',
        'storage/logs', 'bootstrap/cache',
    ];
    foreach ($folders as $folder) {
        $path = base_path($folder);
        if (! is_dir($path) && ! @mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new RuntimeException("Cannot create {$folder}");
        }
    }
    $steps = [['command' => 'mkdir', 'exit' => 0, 'output' => implode("\n", $folders)]];

    // MEDIA_PUBLIC_ROOT set (host without symlinks): uploads live in the web folder itself. Make
    // the folder, and never let a file in it run as a script.
    $mediaRoot = (string) config('filesystems.disks.public_media.root');
    if ($mediaRoot !== storage_path('app/public-media')) {
        if (! is_dir($mediaRoot) && ! @mkdir($mediaRoot, 0775, true) && ! is_dir($mediaRoot)) {
            throw new RuntimeException('Cannot create the MEDIA_PUBLIC_ROOT folder');
        }
        file_put_contents($mediaRoot.'/.htaccess', "Options -Indexes\n".
            "<FilesMatch \"\\.(php\\d?|phtml|phar|pl|py|cgi|sh)$\">\n    Require all denied\n</FilesMatch>\n");
        $steps[] = ['command' => 'media-root', 'exit' => 0, 'output' => $mediaRoot];
    }

    // public/media -> storage/app/public-media (config filesystems.links). Some hosts forbid
    // symlink(): report it, but do not fail the deploy over it.
    try {
        $link = ops_artisan('storage:link');
        if ($link['exit'] !== 0) {
            $link = ['command' => 'storage:link', 'exit' => 0, 'warning' => $link['output']];
        }
    } catch (Throwable $e) {
        $link = ['command' => 'storage:link', 'exit' => 0, 'warning' => $e->getMessage()];
    }
    $steps[] = $link;

    return $steps;
}

/** @return array{command: string, exit: int, output: string, pending: list<string>} */
function ops_pending_migrations(): array
{
    $migrator = app('migrator');
    $files = $migrator->getMigrationFiles(array_merge([database_path('migrations')], $migrator->paths()));
    $ran = $migrator->repositoryExists() ? $migrator->getRepository()->getRan() : [];
    $pending = array_values(array_diff(array_keys($files), $ran));

    return [
        'command' => 'migrate:pending',
        'exit' => 0,
        'output' => $pending === [] ? 'No pending migrations' : count($pending).' pending',
        'pending' => $pending,
    ];
}

/** @return list<string> */
function ops_migration_paths(string $list): array
{
    $paths = array_values(array_filter(array_map('trim', explode(',', $list))));
    if ($paths === []) {
        throw new InvalidArgumentException('No migration paths given');
    }
    foreach ($paths as $path) {
        if (! preg_match('#^database/migrations/[A-Za-z0-9_\-]+\.php$#', $path) || ! is_file(base_path($path))) {
            throw new InvalidArgumentException("Not a migration file: {$path}");
        }
    }

    return $paths;
}

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->make(Kernel::class)->bootstrap();

$expected = (string) config('app.ops_token');
if (strlen($expected) < 32) {
    ops_reply(404, ['error' => 'Not found']);
}
if (! hash_equals($expected, (string) ($_SERVER['HTTP_X_OPS_TOKEN'] ?? ''))) {
    ops_reply(403, ['error' => 'Forbidden']);
}

$action = (string) ($_GET['action'] ?? '');
$writes = ['migrate', 'migrate-all', 'seed', 'create-admin'];
if (in_array($action, $writes, true) && ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    ops_reply(405, ['error' => "Use POST for {$action}"]);
}

try {
    $steps = match ($action) {
        'fix-storage' => ops_fix_storage(),
        'reset' => [ops_artisan('optimize:clear')],
        'pending' => [ops_pending_migrations()],
        'migrate' => [ops_artisan('migrate', [
            '--force' => true,
            '--path' => ops_migration_paths((string) ($_POST['paths'] ?? '')),
        ])],
        'migrate-all' => [ops_artisan('migrate', ['--force' => true])],
        'seed' => [ops_artisan('db:seed', ['--class' => 'Database\\Seeders\\ReferenceDataSeeder', '--force' => true])],
        'create-admin' => [ops_artisan('admin:create-super', ['email' => (string) ($_POST['email'] ?? '')])],
        default => ops_reply(400, ['error' => 'Unknown action']),
    };
} catch (Throwable $e) {
    ops_reply(500, ['action' => $action, 'error' => $e::class.': '.$e->getMessage()]);
}

$failed = array_filter($steps, static fn (array $step): bool => $step['exit'] !== 0);
ops_reply($failed === [] ? 200 : 500, $failed === []
    ? ['action' => $action, 'ok' => true, 'steps' => $steps]
    : ['action' => $action, 'error' => 'A command failed', 'steps' => $steps]);
