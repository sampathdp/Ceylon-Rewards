<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum AgreementStatus: string
{
    use HasTransitions;

    case Draft = 'draft';
    case Active = 'active';
    case Expired = 'expired';
    case Terminated = 'terminated';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Draft->value => [self::Active, self::Terminated],
            self::Active->value => [self::Expired, self::Terminated],
            self::Expired->value => [],
            self::Terminated->value => [],
        ];
    }
}
