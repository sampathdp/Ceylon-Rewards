<?php

declare(strict_types=1);

namespace App\Modules\Partners\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\PartnerCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property bool $is_active
 * @property-read Pivot $pivot Set only when loaded through Partner::categories() (carries `is_primary`)
 */
#[UseFactory(PartnerCategoryFactory::class)]
class PartnerCategory extends Model
{
    /** @use HasFactory<PartnerCategoryFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'partner_categories';

    /** @var list<string> */
    protected $fillable = ['slug', 'name', 'description', 'icon_key', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Whether this is the partner's primary category. Only meaningful when loaded through Partner::categories(). */
    public function isPrimary(): bool
    {
        return (bool) $this->pivot->getAttribute('is_primary');
    }

    /** @return BelongsToMany<Partner, $this> */
    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class, 'partner_category_assignments', 'partner_category_id', 'partner_id')->withPivot('is_primary');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort_order');
    }
}
