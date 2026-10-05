<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Content\Enums\PageStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\WebsitePageFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property PageStatus $status
 * @property Carbon|null $published_at
 */
#[UseFactory(WebsitePageFactory::class)]
class WebsitePage extends Model
{
    /** @use HasFactory<WebsitePageFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'website_pages';

    /** @var list<string> */
    protected $fillable = ['slug', 'title', 'meta_title', 'meta_description', 'published_at', 'updated_by_user_id'];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'published_at' => 'datetime',
        ];
    }

    /** @return HasMany<WebsiteSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(WebsiteSection::class, 'website_page_id');
    }

    /** @return BelongsTo<User, $this> */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
