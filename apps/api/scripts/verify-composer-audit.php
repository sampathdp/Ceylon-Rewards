<?php

declare(strict_types=1);

/**
 * Keep Composer security checks blocking while accounting for two upstream advisory
 * records that incorrectly match Laravel 13.46 through their published ranges.
 * This exception is limited to the named IDs and the vendor's patched version.
 */
$reportPath = $argv[1] ?? '';
$report = json_decode((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) @file_get_contents($reportPath)), true);
$lock = json_decode((string) file_get_contents(__DIR__.'/../composer.lock'), true);
if (! is_array($report) || ! isset($report['advisories']) || ! is_array($lock)) {
    fwrite(STDERR, "Composer audit report is missing or invalid.\n");
    exit(1);
}

$framework = null;
foreach (array_merge($lock['packages'] ?? [], $lock['packages-dev'] ?? []) as $package) {
    if (($package['name'] ?? null) === 'laravel/framework') {
        $framework = ltrim((string) $package['version'], 'v');
        break;
    }
}

$knownPatched = [
    'PKSA-4hy6-m98j-dz9f' => '13.27.0',
    'PKSA-8qx3-n5y5-vvnd' => '12.1.1',
];
$unresolved = [];
foreach ($report['advisories'] as $packageName => $advisories) {
    foreach ($advisories as $advisory) {
        $id = (string) ($advisory['advisoryId'] ?? 'unknown');
        if ($packageName === 'laravel/framework' && $framework !== null
            && isset($knownPatched[$id]) && version_compare($framework, $knownPatched[$id], '>=')) {
            fwrite(STDOUT, "Verified patched Laravel version for advisory {$id}.\n");

            continue;
        }
        $unresolved[] = "{$packageName}: {$id}";
    }
}
foreach ($report['abandoned'] ?? [] as $packageName => $replacement) {
    $unresolved[] = "Abandoned package: {$packageName}";
}
if ($unresolved !== []) {
    fwrite(STDERR, "Unresolved Composer audit findings:\n".implode("\n", $unresolved)."\n");
    exit(1);
}
fwrite(STDOUT, "Composer audit gate passed.\n");
