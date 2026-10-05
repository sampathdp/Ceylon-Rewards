<?php

declare(strict_types=1);

namespace App\Modules\Discounts\Actions;

use App\Modules\Discounts\Models\PartnerDiscount;
use App\Shared\Enums\LifecycleStatus;

/** Marks active discounts past their end date as expired (the `active()` scope already ignores them). */
final class ExpireDiscounts
{
    public function __invoke(): int
    {
        return PartnerDiscount::query()
            ->where('status', LifecycleStatus::Active->value)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->update(['status' => LifecycleStatus::Expired->value, 'updated_at' => now()]);
    }
}
