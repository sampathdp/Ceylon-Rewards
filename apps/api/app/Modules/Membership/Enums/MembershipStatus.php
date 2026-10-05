<?php

declare(strict_types=1);

namespace App\Modules\Membership\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum MembershipStatus: string
{
    use HasTransitions;

    case Pending = 'pending';
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Pending->value => [self::Active, self::Cancelled],
            self::Active->value => [self::Suspended, self::Expired, self::Cancelled],
            self::Suspended->value => [self::Active, self::Expired, self::Cancelled],
            self::Expired->value => [self::Active],
            self::Cancelled->value => [],
        ];
    }
}
