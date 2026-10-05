<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Media\Enums\MediaVisibility;
use App\Modules\Media\Models\MediaFile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Metadata only: no file is written to any disk.
 *
 * @extends Factory<MediaFile>
 */
class MediaFileFactory extends Factory
{
    protected $model = MediaFile::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'disk' => 'public_media',
            'path' => 'demo/'.Str::ulid().'.jpg',
            'original_name' => 'demo-image.jpg',
            'mime_type' => 'image/jpeg',
            'extension' => 'jpg',
            'size_bytes' => fake()->numberBetween(20_000, 900_000),
            'sha256' => hash('sha256', Str::random(40)),
            'width' => 1600,
            'height' => 900,
            'alt_text' => 'Demonstration image',
            'visibility' => MediaVisibility::Public,
        ];
    }

    public function private(): static
    {
        return $this->state(['disk' => 'private_media', 'visibility' => MediaVisibility::Private]);
    }
}
