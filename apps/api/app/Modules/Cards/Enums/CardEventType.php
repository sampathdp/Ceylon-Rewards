<?php

declare(strict_types=1);

namespace App\Modules\Cards\Enums;

use App\Shared\Enums\Concerns\HasValues;

enum CardEventType: string
{
    use HasValues;

    case Issued = 'issued';
    case Activated = 'activated';
    case Blocked = 'blocked';
    case Unblocked = 'unblocked';
    case MarkedLost = 'marked_lost';
    case Replaced = 'replaced';
    case CredentialRotated = 'credential_rotated';
    case Assigned = 'assigned';
    case Unassigned = 'unassigned';
}
