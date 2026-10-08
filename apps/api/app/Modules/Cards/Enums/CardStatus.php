<?php

declare(strict_types=1);

namespace App\Modules\Cards\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum CardStatus: string
{
    use HasTransitions;

    case Unassigned = 'unassigned';
    case Pending = 'pending';
    case Active = 'active';
    case Blocked = 'blocked';
    case Lost = 'lost';
    case Replaced = 'replaced';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Unassigned->value => [self::Active],
            self::Pending->value => [self::Active, self::Blocked, self::Lost, self::Replaced],
            self::Active->value => [self::Blocked, self::Lost, self::Replaced, self::Unassigned],
            self::Blocked->value => [self::Active, self::Lost, self::Replaced],
            self::Lost->value => [self::Replaced],
            self::Replaced->value => [],
        ];
    }
}
