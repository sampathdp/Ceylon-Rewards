<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Enums\RenewalKind;
use App\Modules\Membership\Events\MembershipActivated;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Membership\Support\Term;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Activates a PENDING membership (the sale is complete, benefits start now). Only an
 * admin can do this: there is no customer route that changes a membership status.
 *
 * The term is counted from activation (or from the scheduled start, if that is still
 * in the future), using the plan duration as it is today, and the purchase is recorded
 * as the initial renewal with the price actually charged.
 */
final class ActivateMembership
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $actor, Membership $membership): Membership
    {
        return DB::transaction(function () use ($actor, $membership): Membership {
            $locked = Membership::query()->with('plan')->lockForUpdate()->findOrFail($membership->id);

            if ($locked->status !== MembershipStatus::Pending) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} membership cannot be activated.");
            }

            $customer = User::query()->customers()->findOrFail($locked->customer_id);
            if ($customer->status !== UserStatus::Active) {
                throw ProblemException::conflict('customer_not_active', 'Only an active customer can have a membership activated.');
            }

            $plan = $locked->plan;
            $organization = Organization::query()->findOrFail($locked->organization_id);
            if (! $organization->is_platform) {
                // Organization memberships: central staff only, after an approved application, while the organization is active.
                if (! $actor->hasAbility(Ability::OrganizationsManage)
                    || ! MembershipApplication::query()->where('membership_id', $locked->id)->where('status', 'approved')->exists()
                    || ! $organization->isActive()) {
                    throw ProblemException::conflict('corporate_activation_unavailable', 'This organization membership is not ready for activation.');
                }
            }
            if (! $plan->is_active) {
                throw ProblemException::conflict('plan_not_active', 'This membership plan is no longer sold.');
            }

            $starts = $locked->starts_at->isFuture() ? $locked->starts_at : now();
            Term::guard($plan->duration_months);
            $expires = Term::end($starts, $plan->duration_months);

            $locked->forceFill(['status' => MembershipStatus::Active, 'starts_at' => $starts, 'expires_at' => $expires])->save();

            MembershipRenewal::create([
                'membership_id' => $locked->id,
                'membership_plan_id' => $plan->id,
                'kind' => RenewalKind::Initial,
                'price_minor' => $plan->price_minor,
                'currency' => $plan->currency,
                'previous_expires_at' => null,
                'new_expires_at' => $expires,
                'purchased_at' => now(),
                'recorded_by_user_id' => $actor->id,
            ]);

            MembershipStatusHistory::create([
                'membership_id' => $locked->id,
                'from_status' => MembershipStatus::Pending,
                'to_status' => MembershipStatus::Active,
                'reason' => 'Membership activated',
                'changed_by_user_id' => $actor->id,
            ]);

            $this->audit->record('membership.activated', $locked,
                ['status' => 'pending'],
                ['status' => 'active', 'starts_at' => $starts->toIso8601ZuluString(), 'expires_at' => $expires->toIso8601ZuluString()],
                $actor,
            );

            MembershipActivated::dispatch($locked->id);

            return $locked;
        });
    }
}
