<?php

declare(strict_types=1);

namespace Tests\Concerns;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

trait AssertsDatabaseRules
{
    /**
     * Assert that MySQL itself (FK, unique, CHECK) rejects the write. Runs inside a
     * savepoint so the surrounding test transaction stays usable afterwards.
     */
    protected function assertDatabaseRejects(callable $write, string $because = ''): void
    {
        try {
            DB::transaction($write);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('Expected the database to reject this write'.($because !== '' ? " ({$because})" : '').'.');
    }

    /** @return list<object> */
    protected function infoSchema(string $sql, array $bindings = []): array
    {
        return DB::select($sql, [DB::connection()->getDatabaseName(), ...$bindings]);
    }
}
