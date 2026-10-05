<?php

declare(strict_types=1);

namespace App\Shared\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Every externally addressable row has a ULID `public_id` (ADR-0004). It is set
 * once on creation, is not mass-assignable, and is the route key, so internal
 * bigint ids never appear in URLs or API responses.
 */
trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(static function ($model): void {
            if (empty($model->public_id)) {
                $model->public_id = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }
}
