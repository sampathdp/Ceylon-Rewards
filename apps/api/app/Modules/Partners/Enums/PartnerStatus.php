<?php

declare(strict_types=1);

namespace App\Modules\Partners\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum PartnerStatus: string
{
    use HasTransitions;

    case Draft = 'draft';
    case Active = 'active';
    case Inactive = 'inactive';
    case Suspended = 'suspended';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Draft->value => [self::Active, self::Inactive],
            self::Active->value => [self::Inactive, self::Suspended],
            self::Inactive->value => [self::Active, self::Suspended],
            self::Suspended->value => [self::Active, self::Inactive],
        ];
    }
}
