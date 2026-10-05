<?php

declare(strict_types=1);

namespace App\Shared\Http\Requests;

use Illuminate\Pagination\Cursor;

/**
 * Base for append-only, ever-growing collections (audit and verification logs):
 * cursor pagination (`cursor`, `per_page`) with a fixed newest-first order. There is
 * no `page`, `sort` or free-text `q`: offset paging gets slower with every row, and
 * these tables are filtered by exact, indexed fields only.
 */
abstract class CursorListRequest extends ListRequest
{
    public function rules(): array
    {
        return array_merge([
            // Laravel silently restarts from page one on a cursor it cannot decode; a client that sent garbage should be told.
            'cursor' => ['sometimes', 'string', 'max:500', static function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || Cursor::fromEncoded($value) === null) {
                    $fail('The cursor is not valid.');
                }
            }],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ], $this->filterRules());
    }

    /**
     * `from` / `to` date bounds shared by the log endpoints.
     *
     * @return array<string, list<string>>
     */
    protected static function dateRangeRules(): array
    {
        return [
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ];
    }

    public function from(): ?string
    {
        return $this->filter('from');
    }

    public function to(): ?string
    {
        return $this->filter('to');
    }
}
