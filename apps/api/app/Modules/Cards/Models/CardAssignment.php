<?php

declare(strict_types=1);

namespace App\Modules\Cards\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One stretch of time a card was held by a membership. Closed (never deleted) when the card leaves it.
 *
 * @property Carbon $assigned_at
 * @property Carbon|null $unassigned_at
 */
class CardAssignment extends Model
{
    protected $table = 'card_assignments';

    /** @var list<string> */
    protected $fillable = ['membership_card_id', 'membership_id', 'assigned_at', 'unassigned_at', 'assigned_by_user_id', 'unassigned_by_user_id', 'end_reason', 'reason'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime', 'unassigned_at' => 'datetime'];
    }

    /** @return BelongsTo<MembershipCard, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'membership_card_id');
    }

    /** @return BelongsTo<Membership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }
}
