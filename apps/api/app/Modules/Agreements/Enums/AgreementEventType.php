<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum AgreementEventType: string
{
    use HasValues;

    case Created = 'created';
    case Activated = 'activated';
    case Expired = 'expired';
    case Terminated = 'terminated';
    case Amended = 'amended';
    case DocumentReplaced = 'document_replaced';
}
