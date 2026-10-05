<?php

declare(strict_types=1);

namespace App\Shared\Queue;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Defaults every queued job or listener should have (ADR-0012): a few retries with
 * growing delays, dispatch only after the surrounding transaction commits (so a
 * worker never sees a row that was rolled back), and a failure log line that names
 * the job and exception class but never the payload, which may hold personal data.
 *
 * Jobs using this must be idempotent: a retry after a partial run must be harmless.
 */
trait RetriesSafely
{
    public int $tries = 3;

    public bool $afterCommit = true;

    /** @return list<int> seconds before retry 1, 2, ... */
    public function backoff(): array
    {
        return [10, 60, 300];
    }

    public function failed(Throwable $e): void
    {
        Log::error('queue.job_failed', ['job' => static::class, 'exception' => $e::class]);
    }
}
