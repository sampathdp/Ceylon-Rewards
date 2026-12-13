<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Media\Models\MediaFile;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A media-library entry owned by one organization. The file itself is a public, re-encoded MediaFile. */
class OrganizationMedia extends Model
{
    use HasPublicId;

    protected $table = 'organization_media';

    /** @var list<string> */
    protected $fillable = ['title', 'alt_text'];

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }

    public function url(): ?string
    {
        return $this->file?->publicUrl();
    }

    /** @return array{id: string, url: string|null, alt: string|null, width: int|null, height: int|null} */
    public function toImage(): array
    {
        return [
            'id' => $this->public_id, 'url' => $this->url(), 'alt' => $this->alt_text,
            'width' => $this->file?->width === null ? null : (int) $this->file->width,
            'height' => $this->file?->height === null ? null : (int) $this->file->height,
        ];
    }
}
