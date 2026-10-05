<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Query counting for N+1 checks. Models are strict in tests (a lazy load throws),
 * so these assertions guard the other half: a list must cost the same number of
 * queries for 5 rows as for 25.
 */
trait CountsQueries
{
    /** Number of SQL statements the callback ran. */
    protected function queriesDuring(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $callback();

            return count(DB::getQueryLog());
        } finally {
            DB::disableQueryLog();
        }
    }
}
