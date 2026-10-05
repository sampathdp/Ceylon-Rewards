<?php

declare(strict_types=1);

namespace App\Modules\Verification\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum VerificationChannel: string
{
    use HasValues;

    case Qr = 'qr';
    case Nfc = 'nfc';
    case Manual = 'manual';
}
