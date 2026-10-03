<?php

declare(strict_types=1);

namespace App\Modules\System\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Readiness probe: checks the dependencies the API needs to serve traffic.
 * Reports only pass/fail per check, never hostnames, versions or error text.
 */
final class HealthController
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->passes(static fn () => DB::connection()->getPdo()),
            'cache' => $this->passes(static function (): void {
                Cache::put('health-check', true, 10);
                Cache::get('health-check');
            }),
        ];

        $healthy = ! in_array(false, $checks, true);

        return response()->json(
            ['data' => ['status' => $healthy ? 'ok' : 'degraded', 'checks' => $checks]],
            $healthy ? 200 : 503,
        )->header('Cache-Control', 'no-store');
    }

    private function passes(callable $check): bool
    {
        try {
            $check();

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
