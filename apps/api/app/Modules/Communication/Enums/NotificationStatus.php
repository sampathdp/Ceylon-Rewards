<?php

declare(strict_types=1);

namespace App\Modules\Communication\Enums;

use App\Shared\Enums\Concerns\HasTransitions;

enum NotificationStatus: string
{
    use HasTransitions;

    case Queued = 'queued';
    case Sent = 'sent';
    case Failed = 'failed';

    /** @return array<string, list<self>> */
    public static function transitions(): array
    {
        return [
            self::Queued->value => [self::Sent, self::Failed],
            self::Failed->value => [self::Queued],
            self::Sent->value => [],
        ];
    }
}
