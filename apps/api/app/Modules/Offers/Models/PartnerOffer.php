<?php

declare(strict_types=1);

namespace App\Modules\Offers\Models;

use App\Modules\Discounts\Models\PartnerDiscount;
use App\Modules\Partners\Models\Partner;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\PartnerOfferFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property LifecycleStatus $status
 * @property bool $is_featured
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 */
#[UseFactory(PartnerOfferFactory::class)]
class PartnerOffer extends Model
{
    /** @use HasFactory<PartnerOfferFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'partner_offers';

    /** @var list<string> */
    protected $fillable = ['partner_id', 'partner_discount_id', 'title', 'summary', 'description', 'cta_label', 'cta_url', 'starts_at', 'ends_at', 'is_featured', 'display_order'];

    protected function casts(): array
    {
        return [
            'status' => LifecycleStatus::class,
            'is_featured' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /** @return BelongsTo<PartnerDiscount, $this> */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(PartnerDiscount::class, 'partner_discount_id');
    }

    /** @return HasMany<OfferMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(OfferMedia::class, 'partner_offer_id');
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
