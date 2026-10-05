<?php

declare(strict_types=1);

namespace App\Shared\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum LifecycleStatus: string
{
    use HasTransitions;

    case Draft = 'draft';
    case Active = 'active';
    case Paused = 'paused';
    case Expired = 'expired';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Draft->value => [self::Active],
            self::Active->value => [self::Paused, self::Expired],
            self::Paused->value => [self::Active, self::Expired],
            self::Expired->value => [],
        ];
    }
}
