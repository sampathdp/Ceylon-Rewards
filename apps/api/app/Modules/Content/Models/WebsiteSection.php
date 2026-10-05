<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Modules\Content\Enums\SectionType;
use App\Modules\Media\Models\MediaFile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property SectionType $type
 * @property bool $is_visible
 */
class WebsiteSection extends Model
{
    protected $table = 'website_sections';

    /** @var list<string> */
    protected $fillable = ['website_page_id', 'section_key', 'type', 'heading', 'body', 'cta_label', 'cta_url', 'media_file_id', 'sort_order', 'is_visible'];

    protected function casts(): array
    {
        return [
            'type' => SectionType::class,
            'is_visible' => 'boolean',
        ];
    }

    /** @return BelongsTo<WebsitePage, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(WebsitePage::class, 'website_page_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }
}
