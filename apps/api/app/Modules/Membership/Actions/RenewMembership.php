<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Enums\RenewalKind;
use App\Modules\Membership\Events\MembershipRenewed;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Membership\Support\Term;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Extends a membership by one plan term and records the price charged.
 *
 * - active: the new term starts where the current one ends (never earlier than now),
 *   so renewing early loses no time.
 * - expired: reactivated, with a fresh term from now.
 * - pending, suspended, cancelled: refused. A suspension is lifted first; a cancelled
 *   membership is over and the customer gets a new one.
 */
final class RenewMembership
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $actor, Membership $membership, ?string $planPublicId = null): Membership
    {
        return DB::transaction(function () use ($actor, $membership, $planPublicId): Membership {
            $locked = Membership::query()->lockForUpdate()->findOrFail($membership->id);

            if (! in_array($locked->status, [MembershipStatus::Active, MembershipStatus::Expired], true)) {
                throw ProblemException::conflict('membership_not_renewable', "A {$locked->status->value} membership cannot be renewed.");
            }

            // An expired membership takes the single live slot of the customer back when renewed; refuse if a newer one holds it.
            if ($locked->status === MembershipStatus::Expired
                && Membership::query()->live()->where('customer_id', $locked->customer_id)->whereKeyNot($locked->id)->exists()) {
                throw ProblemException::conflict('already_active_membership', 'The customer already has a newer current membership. Renew that one instead.');
            }

            $plan = $planPublicId === null
                ? MembershipPlan::query()->findOrFail($locked->membership_plan_id)
                : MembershipPlan::query()->where('public_id', $planPublicId)->firstOrFail();

            if (! $plan->is_active) {
                throw ProblemException::conflict('plan_not_active', 'This membership plan is no longer sold.');
            }

            $from = $locked->status;
            $previousExpiry = $locked->expires_at;
            $base = $from === MembershipStatus::Active && $previousExpiry->isFuture() ? $previousExpiry : now();
            Term::guard($plan->duration_months);
            $newExpiry = Term::end($base, $plan->duration_months);

            $locked->forceFill([
                'status' => MembershipStatus::Active,
                'membership_plan_id' => $plan->id,
                'expires_at' => $newExpiry,
            ]);
            if ($from === MembershipStatus::Expired) {
                $locked->starts_at = now();
            }
            $locked->save();

            MembershipRenewal::create([
                'membership_id' => $locked->id,
                'membership_plan_id' => $plan->id,
                'kind' => RenewalKind::Renewal,
                'price_minor' => $plan->price_minor,
                'currency' => $plan->currency,
                'previous_expires_at' => $previousExpiry,
                'new_expires_at' => $newExpiry,
                'purchased_at' => now(),
                'recorded_by_user_id' => $actor->id,
            ]);

            if ($from !== MembershipStatus::Active) {
                MembershipStatusHistory::create([
                    'membership_id' => $locked->id,
                    'from_status' => $from,
                    'to_status' => MembershipStatus::Active,
                    'reason' => 'Membership renewed',
                    'changed_by_user_id' => $actor->id,
                ]);
            }

            $this->audit->record('membership.renewed', $locked,
                ['expires_at' => $previousExpiry->toIso8601ZuluString(), 'status' => $from->value],
                ['expires_at' => $newExpiry->toIso8601ZuluString(), 'status' => 'active', 'plan' => $plan->code],
                $actor,
            );

            MembershipRenewed::dispatch($locked->id);

            return $locked;
        });
    }
}
