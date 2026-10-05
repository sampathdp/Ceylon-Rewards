<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum UserStatus: string
{
    use HasTransitions;

    case Active = 'active';
    case Suspended = 'suspended';
    case Anonymized = 'anonymized';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Active->value => [self::Suspended, self::Anonymized],
            self::Suspended->value => [self::Active, self::Anonymized],
            self::Anonymized->value => [],
        ];
    }
}
