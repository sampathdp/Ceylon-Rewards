<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\RenewalKind;
use App\Shared\Models\Concerns\AppendOnly;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property RenewalKind $kind
 * @property int $price_minor
 * @property Carbon|null $previous_expires_at
 * @property Carbon $new_expires_at
 * @property Carbon $purchased_at
 */
class MembershipRenewal extends Model
{
    use AppendOnly, HasPublicId;

    protected $table = 'membership_renewals';

    const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['membership_id', 'membership_plan_id', 'kind', 'price_minor', 'currency', 'previous_expires_at', 'new_expires_at', 'purchased_at', 'recorded_by_user_id'];

    protected function casts(): array
    {
        return [
            'kind' => RenewalKind::class,
            'price_minor' => 'integer',
            'previous_expires_at' => 'datetime',
            'new_expires_at' => 'datetime',
            'purchased_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Membership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }

    /** @return BelongsTo<MembershipPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
