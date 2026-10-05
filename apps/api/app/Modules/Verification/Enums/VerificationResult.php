<?php

declare(strict_types=1);

namespace App\Modules\Verification\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum VerificationResult: string
{
    use HasValues;

    case Valid = 'valid';
    case Expired = 'expired';
    case InactiveMembership = 'inactive_membership';
    case CardNotActive = 'card_not_active';
    case NotFound = 'not_found';
    case RateLimited = 'rate_limited';
    case Malformed = 'malformed';
}
