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
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Cards\Support\CardStock;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Replaces a lost, blocked or damaged physical card. In one transaction the old card
 * becomes REPLACED (permanently dead, linked to its successor) and a new card with a
 * new secret becomes ACTIVE, so there is never a moment with two working physical cards
 * and the old secret stops verifying on the very next scan. Digital cards are not
 * replaced by staff: the member re-issues their own QR.
 *
 * With `$stock` the successor is an already manufactured UNASSIGNED card instead of a freshly
 * minted one; its URL is already printed, so no secret is returned for it.
 */
final class ReplacePhysicalCard
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @return array{card: MembershipCard, token: string|null} */
    public function __invoke(User $actor, MembershipCard $old, ?string $reason = null, ?MembershipCard $stock = null): array
    {
        return DB::transaction(function () use ($actor, $old, $reason, $stock): array {
            $locked = MembershipCard::query()->with('membership')->lockForUpdate()->findOrFail($old->id);

            if ($locked->kind !== CardKind::Physical) {
                throw ProblemException::conflict('card_kind_not_replaceable', 'Only physical cards are replaced by staff. A digital card is re-issued by the member.');
            }
            if (! $locked->status->canTransitionTo(CardStatus::Replaced)) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} card cannot be replaced.");
            }

            if ($stock !== null) {
                $new = MembershipCard::query()->lockForUpdate()->findOrFail($stock->id);
                if ($new->kind !== CardKind::Physical || $new->status !== CardStatus::Unassigned) {
                    throw ProblemException::conflict('card_not_assignable', 'The replacement must be an unassigned physical card.');
                }
                CardStock::guardOrganization($new, $locked->membership);
                $token = null;
            } else {
                $credential = CardCredentials::generate();
                // Created PENDING so it does not collide with the old card while that one is still the active physical card.
                $new = IssuePhysicalCard::insert($locked->membership, CardKind::Physical, CardStatus::Pending, $credential);
                $token = $credential['token'];
            }

            $from = $locked->status;
            $locked->forceFill(['status' => CardStatus::Replaced, 'replaced_by_card_id' => $new->id])->save();
            $new->forceFill(['membership_id' => $locked->membership_id, 'status' => CardStatus::Active, 'activated_at' => $new->activated_at ?? now(), 'assigned_at' => now()])->save();

            CardAssignments::close($locked, $actor, 'replaced');
            CardAssignments::open($new, (int) $locked->membership_id, $actor, 'Replacement card');

            MembershipCardEvent::create([
                'membership_card_id' => $locked->id, 'event' => CardEventType::Replaced, 'from_status' => $from, 'to_status' => CardStatus::Replaced,
                'related_card_id' => $new->id, 'actor_user_id' => $actor->id, 'reason' => $reason,
            ]);
            MembershipCardEvent::create([
                'membership_card_id' => $new->id, 'event' => CardEventType::Issued, 'from_status' => null, 'to_status' => CardStatus::Active,
                'related_card_id' => $locked->id, 'actor_user_id' => $actor->id, 'reason' => 'Replacement card',
            ]);
            $this->audit->record('card.replaced', $locked, ['status' => $from->value], ['status' => 'replaced', 'replacement' => $new->public_id, 'reason' => $reason], $actor);

            return ['card' => $new, 'token' => $token];
        });
    }
}
