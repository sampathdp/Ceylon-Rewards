<?php

declare(strict_types=1);

namespace App\Modules\Cards\Support;

use App\Modules\Cards\Models\CardAssignment;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Services\OrganizationInvites;

/** Opens and closes the assignment history rows. Callers hold the transaction and the card lock. */
final class CardAssignments
{
    /** Also ends the card's unused registration link: the card now belongs to someone. */
    public static function open(MembershipCard $card, int $membershipId, User $actor, ?string $reason = null): CardAssignment
    {
        OrganizationInvites::cardTaken($card, $actor);

        return CardAssignment::create([
            'membership_card_id' => $card->id, 'membership_id' => $membershipId, 'assigned_at' => now(),
            'assigned_by_user_id' => $actor->id, 'reason' => $reason,
        ]);
    }

    public static function close(MembershipCard $card, User $actor, string $endReason): void
    {
        CardAssignment::query()->where('membership_card_id', $card->id)->whereNull('unassigned_at')
            ->update(['unassigned_at' => now(), 'unassigned_by_user_id' => $actor->id, 'end_reason' => $endReason]);
    }
}
