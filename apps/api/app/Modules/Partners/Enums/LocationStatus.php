<?php

declare(strict_types=1);

namespace App\Modules\Partners\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum LocationStatus: string
{
    use HasTransitions;

    case Active = 'active';
    case Inactive = 'inactive';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Active->value => [self::Inactive],
            self::Inactive->value => [self::Active],
        ];
    }
}
