<?php

declare(strict_types=1);

namespace App\Modules\Media\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Media\Enums\MediaVisibility;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\MediaFileFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property MediaVisibility $visibility
 * @property int $size_bytes
 */
#[UseFactory(MediaFileFactory::class)]
class MediaFile extends Model
{
    /** @use HasFactory<MediaFileFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'media_files';

    /** @var list<string> */
    protected $fillable = ['disk', 'path', 'original_name', 'mime_type', 'extension', 'size_bytes', 'sha256', 'width', 'height', 'alt_text', 'visibility', 'uploaded_by_user_id'];

    protected function casts(): array
    {
        return [
            'visibility' => MediaVisibility::class,
            'size_bytes' => 'integer',
        ];
    }

    /**
     * The CDN/public URL, only for public files. Private files have no URL here: they are
     * served through short-lived signed URLs by the Media module (ADR-0007).
     */
    public function publicUrl(): ?string
    {
        if ($this->visibility !== MediaVisibility::Public) {
            return null;
        }

        return Storage::disk($this->disk)->url($this->path);
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
