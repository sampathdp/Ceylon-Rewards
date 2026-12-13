<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $status draft | published | suspended | archived
 * @property int $content_version
 * @property list<array{platform: string, url: string}>|null $social_links
 * @property Carbon|null $published_at
 */
class OrganizationWebsite extends Model
{
    public const STATUSES = ['draft', 'published', 'suspended', 'archived'];

    protected $table = 'organization_websites';

    /** @var list<string> */
    protected $fillable = [
        'display_name', 'tagline', 'default_language', 'contact_email', 'contact_phone',
        'contact_address', 'social_links', 'seo_title', 'seo_description',
    ];

    protected function casts(): array
    {
        return ['social_links' => 'array', 'content_version' => 'integer', 'published_at' => 'datetime'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
