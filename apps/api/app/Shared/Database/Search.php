<?php

declare(strict_types=1);

namespace App\Shared\Database;

use Illuminate\Database\Eloquent\Builder;

/**
 * Database-safe search helpers. User input only ever reaches the database as a
 * bound parameter, and LIKE wildcards inside it are escaped.
 *
 * Search is *prefix* matching (`term%`) wherever a plain index exists: a leading
 * wildcard (`%term%`) cannot use an index and scans the whole table.
 */
final class Search
{
    /** Escapes LIKE wildcards so `50%` searches for the text "50%", not "50 followed by anything". */
    public static function escapeLike(string $term): string
    {
        return addcslashes($term, '\%_');
    }

    /**
     * `column LIKE 'term%'` over one or more indexed columns (OR).
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $columns
     */
    public static function prefix(Builder $query, array $columns, string $term): void
    {
        $like = self::escapeLike($term).'%';

        $query->where(static function (Builder $q) use ($columns, $like): void {
            foreach ($columns as $column) {
                $q->orWhere($column, 'like', $like);
            }
        });
    }
}
