<?php

declare(strict_types=1);

namespace App\Modules\Content\Models;

use App\Shared\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;

/**
 * @property SocialPlatform $platform
 * @property bool $is_active
 */
class SocialLink extends Model
{
    protected $table = 'social_links';

    /** @var list<string> */
    protected $fillable = ['platform', 'url', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
            'is_active' => 'boolean',
        ];
    }
}
