<?php

declare(strict_types=1);

namespace App\Modules\Identity\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Eloquent provider restricted to one account type AND to active accounts.
 *
 * Because every lookup (login by credentials, restoring a session by id) goes
 * through newModelQuery(), a customer id can never resolve on the admin guard
 * (or vice versa), a suspended or anonymized account loses its session on the
 * very next request, and an account without its matching profile cannot sign in.
 */
class TypedUserProvider extends EloquentUserProvider
{
    public function __construct(Hasher $hasher, string $model, private readonly string $type)
    {
        parent::__construct($hasher, $model);
    }

    protected function newModelQuery($model = null)
    {
        $query = parent::newModelQuery($model);

        return $query
            ->where('type', $this->type)
            ->where('status', 'active')
            ->whereHas($this->type === 'admin' ? 'adminProfile' : 'customerProfile');
    }
}
