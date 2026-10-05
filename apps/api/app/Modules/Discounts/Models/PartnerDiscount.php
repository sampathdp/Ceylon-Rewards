<?php

declare(strict_types=1);

namespace App\Modules\Discounts\Models;

use App\Modules\Discounts\Enums\DiscountType;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerLocation;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\PartnerDiscountFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property DiscountType $type
 * @property LifecycleStatus $status
 * @property int|null $fixed_amount_minor
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 */
#[UseFactory(PartnerDiscountFactory::class)]
class PartnerDiscount extends Model
{
    /** @use HasFactory<PartnerDiscountFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'partner_discounts';

    /** @var list<string> */
    protected $fillable = ['partner_id', 'title', 'description', 'type', 'percent_value', 'fixed_amount_minor', 'currency', 'benefit_description', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'type' => DiscountType::class,
            'status' => LifecycleStatus::class,
            'percent_value' => 'decimal:2',
            'fixed_amount_minor' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /** @return HasMany<DiscountRule, $this> */
    public function rules(): HasMany
    {
        return $this->hasMany(DiscountRule::class, 'partner_discount_id');
    }

    /** @return BelongsToMany<PartnerLocation, $this> */
    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(PartnerLocation::class, 'partner_discount_locations', 'partner_discount_id', 'partner_location_id');
    }

    /**
     * Active AND inside its date window; never trusts `status` alone.
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', LifecycleStatus::Active->value)
            ->where('starts_at', '<=', now())
            ->where(static fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
