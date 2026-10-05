<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Media\Models\MediaFile;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\WebsiteBannerFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property LifecycleStatus $status
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 */
#[UseFactory(WebsiteBannerFactory::class)]
class WebsiteBanner extends Model
{
    /** @use HasFactory<WebsiteBannerFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'website_banners';

    /** @var list<string> */
    protected $fillable = ['placement', 'title', 'subtitle', 'media_file_id', 'cta_label', 'cta_url', 'starts_at', 'ends_at', 'sort_order'];

    protected function casts(): array
    {
        return [
            'status' => LifecycleStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }

    /**
     * Active, and inside the optional window (NULL bounds are open-ended).
     *
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', LifecycleStatus::Active->value)
            ->where(static fn (Builder $q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(static fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }
}
