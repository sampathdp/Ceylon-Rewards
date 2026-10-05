<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum UserType: string
{
    use HasValues;

    case Customer = 'customer';
    case Admin = 'admin';
}
