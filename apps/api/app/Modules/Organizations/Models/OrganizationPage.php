<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A website page. `blocks` is the draft being edited; `published_blocks`/`published_title` are the snapshot
 * taken at publish time and the only content the public API ever returns. `status`, `template`, the
 * snapshot and `lock_version` are set by the page actions only.
 *
 * @property list<array<string, mixed>>|null $blocks
 * @property list<array<string, mixed>>|null $published_blocks
 * @property string $status
 * @property string $template
 * @property int $lock_version
 * @property bool $is_visible
 * @property bool $has_unpublished_changes
 * @property Carbon|null $published_at
 */
class OrganizationPage extends Model
{
    use HasPublicId;

    public const HOME = 'home';

    public const TEMPLATES = ['home', 'partners', 'offers', 'membership', 'how_it_works', 'about', 'custom'];

    protected $table = 'organization_pages';

    /** @var list<string> */
    protected $fillable = ['slug', 'title', 'seo_title', 'meta_description', 'og_image_media_id', 'blocks', 'is_visible', 'sort_order'];

    protected function casts(): array
    {
        return [
            'blocks' => 'array', 'published_blocks' => 'array', 'is_visible' => 'boolean',
            'has_unpublished_changes' => 'boolean', 'lock_version' => 'integer', 'sort_order' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<OrganizationMedia, $this> */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(OrganizationMedia::class, 'og_image_media_id');
    }

    public function isHome(): bool
    {
        return $this->template === self::HOME;
    }

    public function isPublic(): bool
    {
        return $this->status === 'published' && $this->is_visible;
    }
}
