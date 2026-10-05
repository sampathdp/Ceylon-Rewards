<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Events\MembershipSuspended;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Suspends an active membership or lifts the suspension. A suspended membership
 * stops granting benefits at once (verification checks status, not just dates).
 * A suspension cannot be lifted after the term ended: the membership is renewed instead.
 */
final class SuspendMembership
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function suspend(User $actor, Membership $membership, ?string $reason = null): Membership
    {
        return $this->transition($actor, $membership, MembershipStatus::Suspended, 'membership.suspended', $reason);
    }

    public function reinstate(User $actor, Membership $membership, ?string $reason = null): Membership
    {
        return $this->transition($actor, $membership, MembershipStatus::Active, 'membership.reinstated', $reason);
    }

    private function transition(User $actor, Membership $membership, MembershipStatus $to, string $action, ?string $reason): Membership
    {
        return DB::transaction(function () use ($actor, $membership, $to, $action, $reason): Membership {
            $locked = Membership::query()->lockForUpdate()->findOrFail($membership->id);

            if (! $locked->status->canTransitionTo($to) || ($to === MembershipStatus::Active && $locked->status !== MembershipStatus::Suspended)) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} membership cannot become {$to->value}.");
            }
            if ($to === MembershipStatus::Active && $locked->expires_at->lte(now())) {
                throw ProblemException::conflict('membership_term_ended', 'The membership term has ended. Renew it instead.');
            }

            $from = $locked->status;
            $locked->forceFill(['status' => $to])->save();

            MembershipStatusHistory::create([
                'membership_id' => $locked->id,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'changed_by_user_id' => $actor->id,
            ]);

            $this->audit->record($action, $locked, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason], $actor);

            if ($to === MembershipStatus::Suspended) {
                MembershipSuspended::dispatch($locked->id);
            }

            return $locked;
        });
    }
}
