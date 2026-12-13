<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Support\Term;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property MembershipStatus $status
 * @property Carbon $starts_at
 * @property Carbon $expires_at
 */
#[UseFactory(MembershipFactory::class)]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'memberships';

    /** @var list<string> */
    protected $fillable = ['membership_number', 'customer_id', 'membership_plan_id', 'organization_id', 'starts_at', 'expires_at'];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * The status that is true right now: an `active` membership past its end date is
     * expired even if the scheduled expiry job has not run yet.
     */
    public function effectiveStatus(): MembershipStatus
    {
        return $this->status === MembershipStatus::Active && $this->expires_at->lte(now())
            ? MembershipStatus::Expired
            : $this->status;
    }

    /**
     * Entitled to benefits right now: active, started, and not past the end of the term
     * (start inclusive, end exclusive). Status alone is never trusted.
     */
    public function isEntitled(): bool
    {
        // A suspended or inactive organization suspends its members' benefits.
        if ($this->organization?->isActive() === false) {
            return false;
        }

        return $this->effectiveStatus() === MembershipStatus::Active && Term::covers($this->starts_at, $this->expires_at, now());
    }

    /** @return BelongsTo<CustomerProfile, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(CustomerProfile::class, 'customer_id', 'user_id');
    }

    /** @return BelongsTo<MembershipPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /** @return HasMany<MembershipCard, $this> */
    public function cards(): HasMany
    {
        return $this->hasMany(MembershipCard::class, 'membership_id');
    }

    /** @return HasMany<MembershipStatusHistory, $this> */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(MembershipStatusHistory::class, 'membership_id');
    }

    /** @return HasMany<MembershipRenewal, $this> */
    public function renewals(): HasMany
    {
        return $this->hasMany(MembershipRenewal::class, 'membership_id');
    }

    /**
     * Pending, active or suspended: the states that occupy the customer's single membership slot.
     *
     * @param  Builder<self>  $query
     */
    public function scopeLive(Builder $query): void
    {
        $query->whereIn('status', [MembershipStatus::Pending->value, MembershipStatus::Active->value, MembershipStatus::Suspended->value]);
    }

    /**
     * Active AND inside its term. Status alone is not trusted: the expiry job may not have run yet.
     *
     * @param  Builder<self>  $query
     */
    public function scopeEntitled(Builder $query): void
    {
        $query->where('status', MembershipStatus::Active->value)
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeDueForExpiry(Builder $query): void
    {
        // An active OR suspended membership whose term has ended is over; a suspension does not stop the clock.
        $query->whereIn('status', [MembershipStatus::Active->value, MembershipStatus::Suspended->value])->where('expires_at', '<=', now());
    }
}
