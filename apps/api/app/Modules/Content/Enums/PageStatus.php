<?php

declare(strict_types=1);

namespace App\Modules\Content\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum PageStatus: string
{
    use HasTransitions;

    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Draft->value => [self::Published],
            self::Published->value => [self::Draft, self::Archived],
            self::Archived->value => [self::Draft],
        ];
    }
}
