<?php

declare(strict_types=1);

namespace App\Modules\Discounts\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum DiscountType: string
{
    use HasValues;

    case Percentage = 'percentage';
    case FixedAmount = 'fixed_amount';
    case CustomBenefit = 'custom_benefit';
}
