<?php

declare(strict_types=1);

namespace App\Modules\Cards\Policies;

use App\Modules\Access\Enums\Ability;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;

/** Admin rules for cards. Cards are never deleted: they end by status change. */
class CardPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAbility(Ability::CardsView);
    }

    public function view(User $actor, MembershipCard $card): bool
    {
        return $actor->hasAbility(Ability::CardsView);
    }

    /** Issuing a card creates a new working credential, so it needs the same authority as replacing one. */
    public function issue(User $actor): bool
    {
        return $actor->hasAbility(Ability::CardsReplace);
    }

    public function replace(User $actor, MembershipCard $card): bool
    {
        return $actor->hasAbility(Ability::CardsReplace);
    }

    /** Blocking, unblocking and marking lost are one authority: stopping or restoring a card. */
    public function block(User $actor, MembershipCard $card): bool
    {
        return $actor->hasAbility(Ability::CardsBlock);
    }

    /** Assigning, unassigning and choosing a stock card as a replacement hand a working credential to a member. */
    public function assign(User $actor, MembershipCard $card): bool
    {
        return $actor->hasAbility(Ability::CardsAssign);
    }

    /** Manufacturing a batch creates many working credentials at once. */
    public function batch(User $actor): bool
    {
        return $actor->hasAbility(Ability::CardsBatch);
    }

    /** The export holds every secret of a batch; the strictest card ability. */
    public function export(User $actor): bool
    {
        return $actor->hasAbility(Ability::CardsExport);
    }
}
