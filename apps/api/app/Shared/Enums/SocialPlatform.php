<?php

declare(strict_types=1);

namespace App\Shared\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum SocialPlatform: string
{
    use HasValues;

    case Facebook = 'facebook';
    case Instagram = 'instagram';
    case X = 'x';
    case Tiktok = 'tiktok';
    case Youtube = 'youtube';
    case Linkedin = 'linkedin';
    case Whatsapp = 'whatsapp';
    case Website = 'website';
}
