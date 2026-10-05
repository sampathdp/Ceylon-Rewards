<?php

declare(strict_types=1);

namespace App\Modules\Partners\Models;

use App\Shared\Enums\SocialPlatform;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property SocialPlatform $platform
 */
class PartnerSocialLink extends Model
{
    protected $table = 'partner_social_links';

    /** @var list<string> */
    protected $fillable = ['partner_id', 'platform', 'url'];

    protected function casts(): array
    {
        return [
            'platform' => SocialPlatform::class,
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }
}
