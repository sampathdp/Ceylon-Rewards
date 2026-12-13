<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\MembershipPlanFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property bool $is_active
 * @property int $duration_months
 * @property int $price_minor
 */
#[UseFactory(MembershipPlanFactory::class)]
class MembershipPlan extends Model
{
    /** @use HasFactory<MembershipPlanFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'membership_plans';

    /** @var list<string> */
    protected $fillable = ['code', 'name', 'description', 'duration_months', 'price_minor', 'currency', 'is_active', 'sort_order'];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'duration_months' => 'integer',
            'price_minor' => 'integer',
        ];
    }

    /** @return HasMany<MembershipPlanBenefit, $this> */
    public function benefits(): HasMany
    {
        return $this->hasMany(MembershipPlanBenefit::class, 'membership_plan_id');
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'membership_plan_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }
}
