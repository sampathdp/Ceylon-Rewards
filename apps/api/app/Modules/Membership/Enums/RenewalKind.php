<?php

declare(strict_types=1);

namespace App\Modules\Membership\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum RenewalKind: string
{
    use HasValues;

    case Initial = 'initial';
    case Renewal = 'renewal';
}
