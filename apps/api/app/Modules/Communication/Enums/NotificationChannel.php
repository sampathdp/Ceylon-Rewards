<?php

declare(strict_types=1);

namespace App\Modules\Communication\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum NotificationChannel: string
{
    use HasValues;

    case Mail = 'mail';
    case Sms = 'sms';
    case InApp = 'in_app';
}
