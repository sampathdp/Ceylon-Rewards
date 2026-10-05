<?php

declare(strict_types=1);

namespace App\Modules\Content\Actions;

use App\Modules\Content\Models\WebsiteBanner;
use App\Shared\Enums\LifecycleStatus;

/** Marks active banners past their end date as expired. */
final class ExpireBanners
{
    public function __invoke(): int
    {
        return WebsiteBanner::query()
            ->where('status', LifecycleStatus::Active->value)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => LifecycleStatus::Expired->value, 'updated_at' => now()]);
    }
}
