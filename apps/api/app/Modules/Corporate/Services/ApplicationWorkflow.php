<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Services;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Actions\AssignCard;
use App\Modules\Cards\Actions\AssignNextStockCard;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Corporate\Models\ApplicationEvent;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\CreateMembership;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Models\OrganizationMembershipSettings;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ApplicationWorkflow
{
    public function __construct(
        private readonly ApplicationAnswers $answers,
        private readonly AuditLogger $audit,
        private readonly CreateMembership $createMembership,
        private readonly ApplicationNotifier $notifier,
        private readonly AssignNextStockCard $assignNextCard,
        private readonly AssignCard $assignCard,
    ) {}

    /**
     * Every registration (self or invite link) joins the approval queue. When the organization needs
     * details that sign-up does not ask for, the application waits for the customer to send them.
     */
    public function openOnRegistration(User $customer, Organization $organization): void
    {
        $needsDetails = collect($organization->settings->eligibility_fields ?? [])->contains(static fn (array $f): bool => (bool) $f['required']);
        $status = $needsDetails ? 'additional_information_required' : 'submitted';

        $application = new MembershipApplication([
            'reference' => 'APP-'.Str::ulid(), 'organization_id' => $organization->id,
            'customer_id' => $customer->id, 'answers' => [], 'submitted_at' => now(),
        ]);
        $application->forceFill(['status' => $status])->save();
        $this->event($application, 'submitted', null, $status, null, $customer);
        $this->audit->record('membership_application.submitted', $application, null, ['organization' => $organization->slug], $customer);
        $this->notifier->send($application, $needsDetails ? $status : 'submitted');
    }

    /** @param array<string, mixed> $answers */
    public function submit(User $customer, array $answers): MembershipApplication
    {
        return DB::transaction(function () use ($customer, $answers): MembershipApplication {
            $profile = CustomerProfile::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();
            $organization = Organization::query()->with('settings')->findOrFail($profile->organization_id ?? Organization::platformId());
            if (! $customer->hasVerifiedEmail() || ! $organization->acceptsApplications()) {
                throw ProblemException::conflict('application_unavailable', 'This organization is not accepting applications for this account.');
            }
            if (Membership::query()->live()->where('customer_id', $customer->id)->exists()
                || MembershipApplication::query()->where('customer_id', $customer->id)
                    ->whereIn('status', ['submitted', 'pending_review', 'additional_information_required', 'approved'])->exists()) {
                throw ProblemException::conflict('application_exists', 'This account already has a current application or membership.');
            }
            $clean = $this->answers->validate($organization->settings, $answers);
            $application = new MembershipApplication([
                'reference' => 'APP-'.Str::ulid(), 'organization_id' => $organization->id,
                'customer_id' => $customer->id, 'answers' => $clean,
                'submitted_at' => now(),
            ]);
            $application->forceFill(['status' => 'submitted'])->save();
            $this->event($application, 'submitted', null, 'submitted', null, $customer);
            $vehicle = $clean['vehicle_registration'] ?? null;
            if (is_string($vehicle) && $vehicle !== '') {
                DB::table('application_vehicle_records')->insert([
                    'membership_application_id' => $application->id,
                    'registration_number' => strtoupper(trim($vehicle)), 'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $this->audit->record('membership_application.submitted', $application, null, ['organization' => $organization->slug], $customer);
            $this->notifier->send($application, 'submitted');

            return $application;
        });
    }

    /** @param array<string, mixed> $answers */
    public function resubmit(User $customer, MembershipApplication $application, array $answers): MembershipApplication
    {
        return DB::transaction(function () use ($customer, $application, $answers): MembershipApplication {
            $application = MembershipApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_unless($application->customer_id === $customer->id, 404);
            if ($application->status !== 'additional_information_required') {
                throw ProblemException::conflict('application_not_resubmittable', 'This application is not awaiting information.');
            }
            $clean = $this->answers->validate($this->settings($application), $answers);
            $this->requireDocuments($application, false);
            $previousVehicle = $application->answers['vehicle_registration'] ?? null;
            $newVehicle = $clean['vehicle_registration'] ?? null;
            if ($previousVehicle !== $newVehicle && is_string($newVehicle) && $newVehicle !== '') {
                DB::table('application_vehicle_records')->insert([
                    'membership_application_id' => $application->id,
                    'registration_number' => strtoupper(trim($newVehicle)), 'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $application->fill(['answers' => $clean, 'reason' => null, 'submitted_at' => now()]);
            $application->forceFill(['status' => 'submitted'])->save();
            $this->event($application, 'resubmitted', 'additional_information_required', 'submitted', null, $customer);
            $this->audit->record('membership_application.resubmitted', $application, null, ['status' => 'submitted'], $customer);
            $this->notifier->send($application, 'resubmitted');

            return $application;
        });
    }

    public function review(User $actor, MembershipApplication $application, string $decision, ?string $note, ?MembershipPlan $plan, ?MembershipCard $card = null): MembershipApplication
    {
        return DB::transaction(function () use ($actor, $application, $decision, $note, $plan, $card): MembershipApplication {
            $application = MembershipApplication::query()->whereKey($application->id)->lockForUpdate()->firstOrFail();
            if (! in_array($application->status, ['submitted', 'pending_review'], true)) {
                throw ProblemException::conflict('application_not_reviewable', 'This application is not ready for review.');
            }
            $from = $application->status;
            if ($decision === 'approved') {
                $this->requireDocuments($application, true);
                $this->requireEligibility($application);
                if ($plan === null || ! $plan->is_active || (int) $plan->organization_id !== (int) $application->organization_id) {
                    throw ValidationException::withMessages(['plan_id' => 'Choose an active plan of this organization.']);
                }
                $customer = $application->customer;
                $membership = ($this->createMembership)($actor, $customer->public_id, $plan->public_id, null, false);
                $application->membership_id = $membership->id;
                // The member gets a card (and with it the membership number) now: the one picked, or the next from stock.
                if ($card === null) {
                    ($this->assignNextCard)($actor, $membership, 'Assigned from stock when the application was approved');
                } elseif (OrganizationInvite::query()->holdingCard()->where('membership_card_id', $card->id)->where('accepted_user_id', '!=', $customer->id)->exists()) {
                    throw ValidationException::withMessages(['card_id' => 'This card is held for someone who registered with its link.']);
                } else {
                    ($this->assignCard)($actor, $card, $membership, 'Picked by the reviewer at approval');
                }
            }
            $application->status = $decision;
            $application->reason = $note;
            $application->reviewed_at = in_array($decision, ['approved', 'rejected'], true) ? now() : null;
            $application->save();
            $this->event($application, $decision, $from, $decision, $note, $actor);
            $this->audit->record('membership_application.'.$decision, $application, ['status' => $from], ['status' => $decision], $actor);
            $this->notifier->send($application, $decision);

            return $application;
        });
    }

    private function requireDocuments(MembershipApplication $application, bool $acceptedOnly): void
    {
        foreach ($this->settings($application)->eligibility_fields ?? [] as $field) {
            if ($field['type'] === 'document' && $field['required']
                && ! $application->documents()->where('kind', $field['key'])->whereIn('status', $acceptedOnly ? ['accepted'] : ['pending', 'accepted'])->exists()) {
                throw ValidationException::withMessages(['documents' => 'Required supporting documents are missing.']);
            }
        }
    }

    private function requireEligibility(MembershipApplication $application): void
    {
        $keys = $this->settings($application)->eligibilityKeys();
        if (in_array('employee_number', $keys, true)
            && ! DB::table('organization_employee_records')->where('organization_id', $application->organization_id)
                ->where('customer_id', $application->customer_id)
                ->where('employee_number', $application->answers['employee_number'] ?? '')
                ->where('status', 'verified')->exists()) {
            throw ProblemException::conflict('employee_not_verified', 'Employee eligibility must be verified before approval.');
        }
        if (in_array('vehicle_registration', $keys, true)) {
            $latestVehicle = DB::table('application_vehicle_records')->where('membership_application_id', $application->id)
                ->orderByDesc('id')->first();
            if ($latestVehicle === null || $latestVehicle->status !== 'verified') {
                throw ProblemException::conflict('vehicle_not_verified', 'Vehicle eligibility must be verified before approval.');
            }
        }
    }

    private function settings(MembershipApplication $application): OrganizationMembershipSettings
    {
        return OrganizationMembershipSettings::query()->where('organization_id', $application->organization_id)->firstOrFail();
    }

    private function event(MembershipApplication $application, string $event, ?string $from, ?string $to, ?string $note, User $actor): void
    {
        ApplicationEvent::query()->create([
            'membership_application_id' => $application->id, 'event' => $event,
            'from_status' => $from, 'to_status' => $to, 'note' => $note,
            'actor_user_id' => $actor->id,
        ]);
    }
}
