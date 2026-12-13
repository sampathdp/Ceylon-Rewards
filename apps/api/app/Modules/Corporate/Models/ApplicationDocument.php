<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use App\Modules\Media\Models\MediaFile;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationDocument extends Model
{
    use HasPublicId;

    protected $fillable = ['membership_application_id', 'media_file_id', 'kind', 'replaces_document_id', 'reviewed_by_user_id', 'review_note', 'reviewed_at'];

    /** @return BelongsTo<MembershipApplication, $this> */
    public function application(): BelongsTo
    {
        return $this->belongsTo(MembershipApplication::class, 'membership_application_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }
}
