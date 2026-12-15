<?php

declare(strict_types=1);

namespace App\Modules\Cards\Models;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\MembershipCardFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property CardKind $kind
 * @property CardStatus $status
 * @property Carbon $issued_at
 * @property Carbon|null $activated_at
 * @property Carbon|null $assigned_at
 */
#[UseFactory(MembershipCardFactory::class)]
class MembershipCard extends Model
{
    /** @use HasFactory<MembershipCardFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'membership_cards';

    /** @var list<string> */
    protected $fillable = ['membership_id', 'card_batch_id', 'card_number', 'credential_hash', 'credential_hint', 'issued_at', 'activated_at', 'assigned_at', 'replaced_by_card_id'];

    /** @var list<string> */
    protected $hidden = ['credential_hash'];

    protected function casts(): array
    {
        return [
            'kind' => CardKind::class,
            'status' => CardStatus::class,
            'issued_at' => 'datetime',
            'activated_at' => 'datetime',
            'assigned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Membership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }

    /** @return BelongsTo<CardBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CardBatch::class, 'card_batch_id');
    }

    /** @return HasMany<CardAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(CardAssignment::class, 'membership_card_id');
    }

    /** @return BelongsTo<MembershipCard, $this> */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(MembershipCard::class, 'replaced_by_card_id');
    }

    /** @return HasOne<MembershipCard, $this> */
    public function replaces(): HasOne
    {
        return $this->hasOne(MembershipCard::class, 'replaced_by_card_id');
    }

    /**
     * Registration invites made from this card (see OrganizationInvite::scopeHoldingCard).
     *
     * @return HasMany<OrganizationInvite, $this>
     */
    public function invites(): HasMany
    {
        return $this->hasMany(OrganizationInvite::class, 'membership_card_id');
    }

    /** @return HasMany<MembershipCardEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(MembershipCardEvent::class, 'membership_card_id');
    }
}
