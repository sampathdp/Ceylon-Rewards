<?php

declare(strict_types=1);

namespace App\Modules\Offers\Actions;

use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Offers\Models\SpecialOffer;
use App\Shared\Enums\LifecycleStatus;

/**
 * An offer past its end date must not stay `active`. The `active()` scopes already
 * hide such rows from the website; this job makes the stored status truthful too.
 */
final class ExpireOffers
{
    public function __invoke(): int
    {
        $count = 0;

        foreach ([PartnerOffer::class, SpecialOffer::class] as $model) {
            $count += $model::query()
                ->where('status', LifecycleStatus::Active->value)
                ->whereNotNull('ends_at')
                ->where('ends_at', '<=', now())
                ->update(['status' => LifecycleStatus::Expired->value, 'updated_at' => now()]);
        }

        return $count;
    }
}
