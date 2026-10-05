<?php

declare(strict_types=1);

namespace App\Modules\Communication\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum ContactMessageStatus: string
{
    use HasTransitions;

    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';
    case Spam = 'spam';
    case Archived = 'archived';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::New->value => [self::Read, self::Replied, self::Spam, self::Archived],
            self::Read->value => [self::Replied, self::Spam, self::Archived],
            self::Replied->value => [self::Archived],
            self::Spam->value => [self::Read, self::Archived],
            self::Archived->value => [self::Read],
        ];
    }
}
