<?php

declare(strict_types=1);

namespace App\Modules\Media\Http\Resources;

use App\Modules\Media\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An image safe to show anyone: its public URL, size and alt text. Never the disk,
 * storage path, hash or uploader. Private files serialize to nothing.
 *
 * @mixin MediaFile
 */
class PublicImageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'url' => $this->publicUrl(),
            'width' => $this->width,
            'height' => $this->height,
            'alt' => $this->alt_text,
        ];
    }
}
