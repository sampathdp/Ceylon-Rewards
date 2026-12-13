<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use App\Modules\Identity\Models\User;
use App\Shared\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property Carbon $created_at */
class ApplicationEvent extends Model
{
    use AppendOnly;

    protected $table = 'membership_application_events';

    protected $fillable = ['membership_application_id', 'event', 'from_status', 'to_status', 'note', 'actor_user_id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
