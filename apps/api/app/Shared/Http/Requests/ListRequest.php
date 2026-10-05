<?php

declare(strict_types=1);

namespace App\Shared\Http\Requests;

use Illuminate\Validation\Validator;

/**
 * Base for validated collection queries: `page`, `per_page`, `q` and `sort`.
 *
 * Subclasses declare the filters they accept (`filterRules`) and the columns
 * clients may sort by (`sortable`). Anything not declared is ignored, never
 * passed to the database, and `sort` values outside the allow-list are a 422.
 * Collections are always paginated: `per_page` defaults to 24 and is capped.
 */
abstract class ListRequest extends ApiFormRequest
{
    public const DEFAULT_PER_PAGE = 24;

    public const MAX_PER_PAGE = 100;

    /** @return array<string, list<mixed>|string> */
    public function rules(): array
    {
        return array_merge([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'q' => ['sometimes', 'string', 'max:100'],
            'sort' => ['sometimes', 'string', 'max:60'],
        ], $this->filterRules());
    }

    /**
     * Endpoint-specific filter rules, e.g. `['status' => ['sometimes', Rule::enum(...)]]`.
     *
     * @return array<string, list<mixed>|string>
     */
    abstract protected function filterRules(): array;

    /**
     * Columns clients may sort by (`name`, `-created_at`, comma separated). Empty = fixed order.
     *
     * @return list<string>
     */
    protected function sortable(): array
    {
        return [];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $sort = $this->input('sort');
            if (! is_string($sort) || $sort === '' || $v->errors()->has('sort')) {
                return;
            }

            foreach (explode(',', $sort) as $field) {
                if (! in_array(ltrim($field, '-'), $this->sortable(), true)) {
                    $v->errors()->add('sort', 'Sorting by "'.$field.'" is not supported.');

                    return;
                }
            }
        });
    }

    public function perPage(): int
    {
        return (int) ($this->validated('per_page') ?? self::DEFAULT_PER_PAGE);
    }

    /** The trimmed search term, or null when absent or blank. */
    public function search(): ?string
    {
        $q = $this->validated('q');
        $q = is_string($q) ? trim($q) : '';

        return $q === '' ? null : $q;
    }

    /**
     * Requested order as [column, direction] pairs, all allow-listed.
     *
     * @return list<array{0: string, 1: 'asc'|'desc'}>
     */
    public function sorts(): array
    {
        $sort = $this->validated('sort');
        if (! is_string($sort) || $sort === '') {
            return [];
        }

        return array_map(
            static fn (string $f): array => [ltrim($f, '-'), str_starts_with($f, '-') ? 'desc' : 'asc'],
            explode(',', $sort),
        );
    }

    /** A validated optional string filter. */
    protected function filter(string $key): ?string
    {
        $value = $this->validated($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
