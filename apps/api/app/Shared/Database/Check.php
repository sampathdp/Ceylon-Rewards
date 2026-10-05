<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Support\Facades\DB;

/**
 * Helpers for MySQL CHECK constraints (enforced from 8.0.16), which the Laravel
 * schema builder has no API for. Used by migrations so that statuses and
 * cross-column rules are guaranteed by the database, not only by application code.
 *
 * Constraint names are `chk_<table>_<suffix>` and must stay unique per schema.
 */
final class Check
{
    /** Add an arbitrary CHECK expression. */
    public static function add(string $table, string $suffix, string $expression): void
    {
        DB::statement(sprintf(
            'ALTER TABLE `%s` ADD CONSTRAINT `chk_%s_%s` CHECK (%s)',
            $table,
            $table,
            $suffix,
            $expression,
        ));
    }

    /**
     * Restrict a column to a fixed list of values (status / type columns).
     * Values are literals on purpose: a migration must keep meaning what it
     * meant when it was written, even if the PHP enum later changes.
     *
     * @param  list<string>  $values
     */
    public static function in(string $table, string $column, array $values): void
    {
        $list = implode(', ', array_map(static fn (string $v): string => "'".str_replace("'", "''", $v)."'", $values));

        self::add($table, $column, "`{$column}` IN ({$list})");
    }
}
