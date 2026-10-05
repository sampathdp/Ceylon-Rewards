<?php

declare(strict_types=1);

namespace App\Modules\Security\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Shared\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property AuthenticationEventType $event
 * @property Carbon $occurred_at
 */
class AuthenticationEvent extends Model
{
    use AppendOnly;

    protected $table = 'authentication_events';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['user_id', 'identifier_hash', 'event', 'ip_hash', 'user_agent_hash', 'occurred_at'];

    protected function casts(): array
    {
        return [
            'event' => AuthenticationEventType::class,
            'occurred_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
