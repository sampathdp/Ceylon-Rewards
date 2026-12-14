<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A customer mobile-app sign-in (one per device). Holds a hash of the bearer token, never the token.
 *
 * @property int $id
 * @property int $user_id
 * @property string $token_hash
 * @property string $name
 * @property Carbon $last_used_at
 * @property Carbon $expires_at
 */
class CustomerAccessToken extends Model
{
    protected $table = 'customer_access_tokens';

    /** @var list<string> */
    protected $fillable = ['name'];

    /** @var list<string> */
    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
