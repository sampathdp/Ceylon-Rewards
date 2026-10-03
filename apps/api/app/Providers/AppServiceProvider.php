<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Catch lazy loading, silently discarded attributes and missing attributes
        // in development and tests; never change behavior in production.
        Model::shouldBeStrict(! $this->app->isProduction());

        $this->configureRateLimiting();
    }

    /**
     * Named limiters (SECURITY-ARCHITECTURE §5). Backed by the cache limiter store,
     * so they move to Redis with configuration only. Feature limiters (auth,
     * verify, uploads) are added by the phase that introduces the endpoint.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', static fn (Request $request): Limit => Limit::perMinute(
            (int) config('api.rate_limits.global_per_minute'),
        )->by((string) $request->ip()));
    }
}
