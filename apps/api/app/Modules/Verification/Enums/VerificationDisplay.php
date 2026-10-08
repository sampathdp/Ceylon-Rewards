<?php

declare(strict_types=1);

namespace App\Modules\Verification\Enums;

/**
 * What a partner is shown after a scan. Five outcomes, each with ONE fixed headline
 * that comes from the server, so no client can invent or soften a status. Only ACTIVE
 * carries member details; every other outcome carries none.
 *
 *  ACTIVE        card good, membership active and inside its term
 *  EXPIRED       the membership term has ended
 *  SUSPENDED     the membership was suspended
 *  CARD_INVALID  the card is blocked, lost, replaced or not yet activated
 *  UNASSIGNED    a manufactured card nobody has been given yet (carries nothing about anyone)
 *  INVALID       unknown, malformed, or otherwise not a usable credential
 */
enum VerificationDisplay: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';
    case CardInvalid = 'card_invalid';
    case Unassigned = 'unassigned';
    case Invalid = 'invalid';

    public function headline(): string
    {
        return match ($this) {
            self::Active => 'ACTIVE',
            self::Expired => 'MEMBERSHIP EXPIRED',
            self::Suspended => 'MEMBERSHIP SUSPENDED',
            self::CardInvalid => 'CARD INVALID',
            self::Unassigned => 'CARD NOT ACTIVATED',
            self::Invalid => 'VERIFICATION INVALID',
        };
    }

    public function isValid(): bool
    {
        return $this === self::Active;
    }
}
