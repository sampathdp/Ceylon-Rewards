<?php

declare(strict_types=1);

namespace App\Shared\Models\Concerns;

use LogicException;

/**
 * For history, event and log tables: rows are inserted once and never changed or
 * removed through Eloquent. (Retention jobs purge with explicit query-builder
 * deletes, which is a deliberate, reviewable act.) Pair with a created_at-only table.
 */
trait AppendOnly
{
    public static function bootAppendOnly(): void
    {
        static::updating(static function (): never {
            throw new LogicException(static::class.' is append-only and cannot be updated.');
        });

        static::deleting(static function (): never {
            throw new LogicException(static::class.' is append-only and cannot be deleted.');
        });
    }

    public function getUpdatedAtColumn(): ?string
    {
        return null;
    }
}
