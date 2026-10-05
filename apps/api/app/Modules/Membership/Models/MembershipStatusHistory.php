<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Shared\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property MembershipStatus|null $from_status
 * @property MembershipStatus $to_status
 */
class MembershipStatusHistory extends Model
{
    use AppendOnly;

    protected $table = 'membership_status_history';

    const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['membership_id', 'from_status', 'to_status', 'reason', 'changed_by_user_id'];

    protected function casts(): array
    {
        return [
            'from_status' => MembershipStatus::class,
            'to_status' => MembershipStatus::class,
        ];
    }

    /** @return BelongsTo<Membership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }

    /** @return BelongsTo<User, $this> */
    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by_user_id');
    }
}
