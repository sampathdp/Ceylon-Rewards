<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Cards\Models\MembershipCard;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single-use registration link into one organization. The secret in the link is never
 * stored: only its SHA-256 hash (`token_hash`), written by OrganizationInvites. An invite made
 * for a card (one per card, made with its batch) reserves that card for whoever registers with it
 * (see AssignNextStockCard); card links never expire by time, only by being used or cancelled.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property string $token_hash
 * @property string|null $email
 * @property string|null $name
 * @property int|null $membership_card_id
 * @property Carbon|null $expires_at null: never expires by time (card links)
 * @property Carbon|null $emailed_at
 * @property Carbon|null $accepted_at
 * @property int|null $accepted_user_id
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by_user_id
 * @property int|null $created_by_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class OrganizationInvite extends Model
{
    use HasPublicId;

    protected $table = 'organization_invites';

    /** @var list<string> */
    protected $fillable = ['email', 'name', 'expires_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'emailed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<MembershipCard, $this> */
    public function card(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'membership_card_id');
    }

    /**
     * Card links someone has registered with: their card waits for that member and is kept out of
     * the stock handed to anyone else. An unused link holds nothing (the card is still ordinary stock).
     *
     * @param  Builder<OrganizationInvite>  $query
     */
    public function scopeHoldingCard(Builder $query): void
    {
        self::whereHoldingCard($query);
    }

    /**
     * The same condition, for a related query (e.g. a card's invites inside withExists).
     *
     * @param  Builder<covariant Model>  $query
     */
    public static function whereHoldingCard(Builder $query): void
    {
        $query->whereNotNull('membership_card_id')->whereNull('revoked_at')->whereNotNull('accepted_at');
    }

    /** pending, accepted, revoked or expired. */
    public function state(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'accepted',
            $this->revoked_at !== null => 'revoked',
            $this->expires_at?->isPast() === true => 'expired',
            default => 'pending',
        };
    }

    public function isUsable(): bool
    {
        return $this->state() === 'pending';
    }
}
