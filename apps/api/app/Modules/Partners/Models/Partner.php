<?php

declare(strict_types=1);

namespace App\Modules\Partners\Models;

use App\Modules\Agreements\Models\PartnerAgreement;
use App\Modules\Discounts\Models\PartnerDiscount;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property PartnerStatus $status
 * @property bool $is_featured
 * @property Carbon|null $published_at
 * @property Carbon|null $submitted_at
 */
#[UseFactory(PartnerFactory::class)]
class Partner extends Model
{
    /** @use HasFactory<PartnerFactory> */
    use HasFactory;

    use HasPublicId, SoftDeletes;

    protected $table = 'partners';

    /** @var list<string> */
    protected $fillable = ['slug', 'business_name', 'legal_name', 'description', 'website_url', 'is_featured', 'logo_media_file_id', 'cover_media_file_id', 'published_at', 'source', 'submitted_at'];

    protected function casts(): array
    {
        return [
            'status' => PartnerStatus::class,
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    /** @return BelongsToMany<PartnerCategory, $this, Pivot, 'pivot'> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PartnerCategory::class, 'partner_category_assignments', 'partner_id', 'partner_category_id')->withPivot('is_primary');
    }

    /** @return BelongsToMany<User, $this, Pivot, 'pivot'> */
    public function owners(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'partner_owners', 'partner_id', 'user_id')->withTimestamps();
    }

    /** @return HasMany<PartnerLocation, $this> */
    public function locations(): HasMany
    {
        return $this->hasMany(PartnerLocation::class, 'partner_id');
    }

    /** @return HasMany<PartnerContact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(PartnerContact::class, 'partner_id');
    }

    /** @return HasMany<PartnerSocialLink, $this> */
    public function socialLinks(): HasMany
    {
        return $this->hasMany(PartnerSocialLink::class, 'partner_id');
    }

    /** @return HasMany<PartnerDiscount, $this> */
    public function discounts(): HasMany
    {
        return $this->hasMany(PartnerDiscount::class, 'partner_id');
    }

    /** @return HasMany<PartnerOffer, $this> */
    public function offers(): HasMany
    {
        return $this->hasMany(PartnerOffer::class, 'partner_id');
    }

    /** @return HasMany<PartnerAgreement, $this> */
    public function agreements(): HasMany
    {
        return $this->hasMany(PartnerAgreement::class, 'partner_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'logo_media_file_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'cover_media_file_id');
    }

    /** @return BelongsToMany<MediaFile, $this> */
    public function gallery(): BelongsToMany
    {
        return $this->belongsToMany(MediaFile::class, 'partner_gallery_media', 'partner_id', 'media_file_id')->withPivot('sort_order');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', PartnerStatus::Active->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    /**
     * Full-text search over name and description (ft_partners_search).
     *
     * @param  Builder<self>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $query->whereFullText(['business_name', 'description'], $term);
    }
}
