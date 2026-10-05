<?php

declare(strict_types=1);

namespace App\Modules\Cards\Enums;

use App\Shared\Enums\Concerns\HasValues;

/**
 * What a card physically is. A membership may hold one active card of each kind: a
 * printed (optionally NFC) card handed out by staff, and the digital card the member
 * shows on a phone. Each has its own credential, so one can be replaced or blocked
 * without touching the other.
 */
enum CardKind: string
{
    use HasValues;

    case Physical = 'physical';
    case Digital = 'digital';
}
