<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Cards\Support\CardAssignments;
use App\Modules\Cards\Support\CardStock;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/** Gives an UNASSIGNED physical card of the membership's own organization to that membership and makes it work. Never creates a member. */
final class AssignCard
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $actor, MembershipCard $card, Membership $membership, ?string $reason = null): MembershipCard
    {
        try {
            return DB::transaction(fn (): MembershipCard => $this->assign($actor, $card, $membership, $reason));
        } catch (UniqueConstraintViolationException) {
            // uq_membership_cards_membership_kind_live: the membership already has a working physical card
            throw ProblemException::conflict('card_already_active', 'This membership already has an active physical card. Replace it instead.');
        }
    }

    private function assign(User $actor, MembershipCard $card, Membership $membership, ?string $reason): MembershipCard
    {
        $locked = MembershipCard::query()->lockForUpdate()->findOrFail($card->id);
        $target = Membership::query()->lockForUpdate()->findOrFail($membership->id);

        if ($locked->kind !== CardKind::Physical || $locked->status !== CardStatus::Unassigned) {
            throw ProblemException::conflict('card_not_assignable', "A {$locked->status->value} card cannot be assigned. Only an unassigned card can.");
        }
        if ($target->status === MembershipStatus::Cancelled) {
            throw ProblemException::conflict('membership_cancelled', 'A cancelled membership cannot be given a card.');
        }
        CardStock::guardOrganization($locked, $target);

        $locked->forceFill([
            'membership_id' => $target->id, 'status' => CardStatus::Active, 'activated_at' => $locked->activated_at ?? now(), 'assigned_at' => now(),
        ])->save();
        CardAssignments::open($locked, $target->id, $actor, $reason);
        $this->numberAfterCard($target, $locked);

        MembershipCardEvent::create([
            'membership_card_id' => $locked->id, 'event' => CardEventType::Assigned, 'from_status' => CardStatus::Unassigned, 'to_status' => CardStatus::Active,
            'actor_user_id' => $actor->id, 'reason' => $reason,
        ]);
        $this->audit->record('card.assigned', $locked, ['status' => 'unassigned'], ['status' => 'active', 'membership' => $target->public_id, 'reason' => $reason], $actor);

        return $locked;
    }

    /**
     * The membership number is the number of the member's first card. It then stays, whatever later
     * happens to the card; a number another membership already carries is never taken.
     */
    private function numberAfterCard(Membership $membership, MembershipCard $card): void
    {
        if (MembershipCard::query()->where('card_number', $membership->membership_number)->exists()
            || Membership::query()->where('membership_number', $card->card_number)->exists()) {
            return;
        }
        $membership->forceFill(['membership_number' => $card->card_number])->save();
    }
}
