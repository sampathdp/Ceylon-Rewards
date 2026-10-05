<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Enums\RenewalKind;
use App\Modules\Membership\Events\MembershipActivated;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Membership\Support\MembershipNumber;
use App\Modules\Membership\Support\Term;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Admin-recorded membership sale: creates an active membership, its initial
 * renewal record (the price actually charged) and the first history row.
 *
 * Locking the customer row serialises concurrent attempts for the same customer,
 * so the "one live membership per customer" rule holds even under a double click;
 * the database's unique index is the backstop.
 */
final class CreateMembership
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(User $actor, string $customerPublicId, string $planPublicId, ?Carbon $startsAt = null, bool $activate = true): Membership
    {
        return DB::transaction(function () use ($actor, $customerPublicId, $planPublicId, $startsAt, $activate): Membership {
            $customer = User::query()->customers()->where('public_id', $customerPublicId)->lockForUpdate()->firstOrFail();
            $plan = MembershipPlan::query()->where('public_id', $planPublicId)->firstOrFail();

            if ($customer->status !== UserStatus::Active) {
                throw ProblemException::conflict('customer_not_active', 'Only an active customer can be given a membership.');
            }
            if (! $plan->is_active) {
                throw ProblemException::conflict('plan_not_active', 'This membership plan is no longer sold.');
            }
            if (Membership::query()->live()->where('customer_id', $customer->id)->exists()) {
                throw ProblemException::conflict('already_active_membership', 'The customer already has a current membership. Renew it instead.');
            }

            $starts = $startsAt ?? now();
            Term::guard($plan->duration_months);
            $expires = Term::end($starts, $plan->duration_months);

            try {
                $membership = $this->insert($customer, $plan, $starts, $expires, $activate ? MembershipStatus::Active : MembershipStatus::Pending);
            } catch (UniqueConstraintViolationException) {
                // Lost a race the lock could not see (e.g. a row created by another path): same answer to the caller.
                throw ProblemException::conflict('already_active_membership', 'The customer already has a current membership. Renew it instead.');
            }

            if (! $activate) {
                // Pending: the sale is not completed yet. The purchase record, event and benefits come at activation.
                MembershipStatusHistory::create([
                    'membership_id' => $membership->id,
                    'from_status' => null,
                    'to_status' => MembershipStatus::Pending,
                    'reason' => 'Membership created, awaiting activation',
                    'changed_by_user_id' => $actor->id,
                ]);
                $this->audit->record('membership.created', $membership, null, ['status' => 'pending', 'plan' => $plan->code], $actor);

                return $membership;
            }

            MembershipRenewal::create([
                'membership_id' => $membership->id,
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
                'membership_id' => $membership->id,
                'from_status' => null,
                'to_status' => MembershipStatus::Active,
                'reason' => 'Membership created',
                'changed_by_user_id' => $actor->id,
            ]);

            $this->audit->record('membership.created', $membership, null, [
                'customer_id' => $customer->public_id,
                'plan' => $plan->code,
                'starts_at' => $starts->toIso8601ZuluString(),
                'expires_at' => $expires->toIso8601ZuluString(),
            ], $actor);

            MembershipActivated::dispatch($membership->id);

            return $membership;
        });
    }

    private function insert(User $customer, MembershipPlan $plan, Carbon $starts, Carbon $expires, MembershipStatus $status): Membership
    {
        // The number is random; a collision is astronomically unlikely, but a retry is cheap.
        for ($attempt = 1; ; $attempt++) {
            try {
                $membership = new Membership([
                    'membership_number' => MembershipNumber::generate(),
                    'customer_id' => $customer->id,
                    'membership_plan_id' => $plan->id,
                    'starts_at' => $starts,
                    'expires_at' => $expires,
                ]);
                $membership->forceFill(['status' => $status])->save();

                return $membership;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3 || ! str_contains($e->getMessage(), 'uq_memberships_number')) {
                    throw $e;
                }
            }
        }
    }
}
