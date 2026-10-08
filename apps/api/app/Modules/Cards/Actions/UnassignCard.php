<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Cards\Support\CardAssignments;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Takes an ACTIVE card back from its membership so it can be assigned again (a card handed
 * out by mistake). Lost, blocked and replaced cards are not unassigned: they stay as history.
 */
final class UnassignCard
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $actor, MembershipCard $card, ?string $reason = null): MembershipCard
    {
        return DB::transaction(function () use ($actor, $card, $reason): MembershipCard {
            $locked = MembershipCard::query()->with('membership:id,public_id')->lockForUpdate()->findOrFail($card->id);

            if ($locked->status !== CardStatus::Active || $locked->membership_id === null) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} card cannot be unassigned.");
            }

            $membership = $locked->membership?->public_id;
            CardAssignments::close($locked, $actor, 'unassigned');
            $locked->forceFill(['membership_id' => null, 'status' => CardStatus::Unassigned, 'assigned_at' => null])->save();

            MembershipCardEvent::create([
                'membership_card_id' => $locked->id, 'event' => CardEventType::Unassigned, 'from_status' => CardStatus::Active, 'to_status' => CardStatus::Unassigned,
                'actor_user_id' => $actor->id, 'reason' => $reason,
            ]);
            $this->audit->record('card.unassigned', $locked, ['status' => 'active', 'membership' => $membership], ['status' => 'unassigned', 'reason' => $reason], $actor);

            return $locked->unsetRelation('membership');
        });
    }
}
