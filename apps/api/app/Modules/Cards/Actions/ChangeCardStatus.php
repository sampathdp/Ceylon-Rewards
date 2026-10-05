<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Block, unblock or mark a card lost. The allowed moves live on CardStatus. Blocking
 * takes effect on the very next scan, because verification reads the card status from
 * the database every time. A replaced card is final and can never come back.
 */
final class ChangeCardStatus
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function block(User $actor, MembershipCard $card, ?string $reason = null): MembershipCard
    {
        return $this->move($actor, $card, CardStatus::Blocked, CardEventType::Blocked, 'card.blocked', $reason);
    }

    public function unblock(User $actor, MembershipCard $card, ?string $reason = null): MembershipCard
    {
        return $this->move($actor, $card, CardStatus::Active, CardEventType::Unblocked, 'card.unblocked', $reason);
    }

    public function markLost(User $actor, MembershipCard $card, ?string $reason = null): MembershipCard
    {
        return $this->move($actor, $card, CardStatus::Lost, CardEventType::MarkedLost, 'card.lost', $reason);
    }

    private function move(User $actor, MembershipCard $card, CardStatus $to, CardEventType $event, string $action, ?string $reason): MembershipCard
    {
        return DB::transaction(function () use ($actor, $card, $to, $event, $action, $reason): MembershipCard {
            $locked = MembershipCard::query()->lockForUpdate()->findOrFail($card->id);

            // Unblocking returns a card to service, so it only applies to a BLOCKED card (a lost card is replaced, not unblocked).
            $allowed = $locked->status->canTransitionTo($to) && ($to !== CardStatus::Active || $locked->status === CardStatus::Blocked);
            if (! $allowed) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} card cannot become {$to->value}.");
            }

            $from = $locked->status;
            $locked->forceFill(['status' => $to])->save();

            MembershipCardEvent::create([
                'membership_card_id' => $locked->id, 'event' => $event, 'from_status' => $from, 'to_status' => $to,
                'actor_user_id' => $actor->id, 'reason' => $reason,
            ]);
            $this->audit->record($action, $locked, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason], $actor);

            return $locked;
        });
    }
}
