<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Media\Services\ImageStore;
use App\Shared\Http\Requests\ApiFormRequest;

/**
 * A profile photo upload. These rules reject obvious mistakes early with friendly
 * messages; the real checks (sniffing the bytes, decoding, re-encoding) happen again
 * in ImageStore, because a client-declared type or extension proves nothing.
 */
class UploadPhotoRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['photo' => self::photoRules()];
    }

    /** @return list<mixed> */
    public static function photoRules(bool $required = true): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'max:'.intdiv(ImageStore::MAX_BYTES, 1024), // kilobytes
            'mimetypes:image/jpeg,image/png,image/webp',
            'extensions:jpg,jpeg,png,webp',
            sprintf('dimensions:min_width=%1$d,min_height=%1$d,max_width=%2$d,max_height=%2$d', ImageStore::MIN_SIDE, ImageStore::MAX_SIDE),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['photo.required' => 'Choose a photo to upload.'] + self::photoMessages();
    }

    /** @return array<string, string> */
    public static function photoMessages(): array
    {
        return [
            'photo.required' => 'Take your live selfie to continue.',
            'photo.max' => 'The photo must be 2 MB or smaller.',
            'photo.mimetypes' => 'The photo must be a JPEG, PNG or WebP image.',
            'photo.extensions' => 'The photo must be a .jpg, .png or .webp file.',
            'photo.dimensions' => sprintf('The photo must be between %d and %d pixels on each side.', ImageStore::MIN_SIDE, ImageStore::MAX_SIDE),
        ];
    }
}
