<?php

declare(strict_types=1);

namespace App\Modules\Discounts\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum DiscountRuleKind: string
{
    use HasValues;

    case MinSpend = 'min_spend';
    case MaxDiscount = 'max_discount';
    case Weekday = 'weekday';
    case Note = 'note';
}
