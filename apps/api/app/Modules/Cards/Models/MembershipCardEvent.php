<?php

declare(strict_types=1);

namespace App\Modules\Cards\Models;

use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Models\Concerns\AppendOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property CardEventType $event
 * @property CardStatus|null $from_status
 * @property CardStatus|null $to_status
 */
class MembershipCardEvent extends Model
{
    use AppendOnly;

    protected $table = 'membership_card_events';

    const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['membership_card_id', 'event', 'from_status', 'to_status', 'related_card_id', 'actor_user_id', 'reason'];

    protected function casts(): array
    {
        return [
            'event' => CardEventType::class,
            'from_status' => CardStatus::class,
            'to_status' => CardStatus::class,
        ];
    }

    /** @return BelongsTo<MembershipCard, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'membership_card_id');
    }

    /** @return BelongsTo<MembershipCard, $this> */
    public function relatedCard(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'related_card_id');
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
