<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\ApplicationEvent;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Corporate\Services\ApplicationNotifier;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\SuspendMembership;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class EligibilityController
{
    public function employee(Request $request, MembershipApplication $application, OrganizationAccess $access, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::EligibilityVerify);
        $data = $request->validate(['status' => ['required', Rule::in(['verified', 'rejected'])], 'note' => ['nullable', 'string', 'max:500']]);
        $number = $application->answers['employee_number'] ?? null;
        if (! is_string($number) || ! preg_match('/^[A-Za-z0-9_-]{1,80}$/', $number)) {
            throw ProblemException::conflict('employee_number_missing', 'The application has no valid employee number.');
        }
        DB::transaction(function () use ($application, $actor, $number, $data, $audit): void {
            $existing = DB::table('organization_employee_records')->where('organization_id', $application->organization_id)
                ->where('employee_number', $number)->lockForUpdate()->first();
            if ($existing !== null && $existing->customer_id !== $application->customer_id) {
                throw ProblemException::conflict('employee_number_taken', 'This employee number belongs to another account.');
            }
            DB::table('organization_employee_records')->updateOrInsert(
                ['organization_id' => $application->organization_id, 'employee_number' => $number],
                ['customer_id' => $application->customer_id, 'status' => $data['status'],
                    'verified_by_user_id' => $actor->id, 'verified_at' => now(), 'updated_at' => now(), 'created_at' => now()],
            );
            ApplicationEvent::query()->create([
                'membership_application_id' => $application->id, 'event' => 'employee_'.$data['status'],
                'note' => $data['note'] ?? null, 'actor_user_id' => $actor->id,
            ]);
            $audit->record('membership_application.employee_'.$data['status'], $application, null, ['status' => $data['status']], $actor);
        });

        return response()->json(['data' => ['status' => $data['status']]]);
    }

    public function terminate(Request $request, MembershipApplication $application, OrganizationAccess $access, AuditLogger $audit, SuspendMembership $suspend, ApplicationNotifier $notifier): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::ApplicationsReview);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        DB::transaction(function () use ($application, $actor, $data, $audit, $suspend, $notifier): void {
            $changed = DB::table('organization_employee_records')->where('organization_id', $application->organization_id)
                ->where('customer_id', $application->customer_id)->where('status', 'verified')
                ->update(['status' => 'terminated', 'terminated_at' => now(), 'updated_at' => now()]);
            if ($changed === 0) {
                throw ProblemException::conflict('employee_not_verified', 'No verified employee record exists for this application.');
            }
            $membership = Membership::query()->where('customer_id', $application->customer_id)->where('organization_id', $application->organization_id)
                ->where('status', MembershipStatus::Active->value)->first();
            if ($membership !== null) {
                $suspend->suspend($actor, $membership, $data['reason']);
            }
            ApplicationEvent::query()->create([
                'membership_application_id' => $application->id, 'event' => 'employee_terminated',
                'note' => $data['reason'], 'actor_user_id' => $actor->id,
            ]);
            $audit->record('membership_application.employee_terminated', $application, null, ['status' => 'terminated'], $actor);
            $notifier->send($application, 'employee_terminated');
        });

        return response()->json(['data' => ['status' => 'terminated']]);
    }

    public function vehicleChange(Request $request, MembershipApplication $application, OrganizationAccess $access, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::ApplicationsReview);
        $data = $request->validate([
            'registration_number' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9 -]+$/'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        DB::transaction(function () use ($application, $actor, $data, $audit): void {
            DB::table('application_vehicle_records')->insert([
                'membership_application_id' => $application->id, 'registration_number' => strtoupper(trim($data['registration_number'])),
                'status' => 'disputed', 'created_at' => now(), 'updated_at' => now(),
            ]);
            ApplicationEvent::query()->create([
                'membership_application_id' => $application->id, 'event' => 'vehicle_change_review_requested',
                'note' => $data['reason'], 'actor_user_id' => $actor->id,
            ]);
            $audit->record('membership_application.vehicle_change_review_requested', $application, null, ['status' => 'manual_review'], $actor);
        });

        return response()->json(['data' => ['status' => 'manual_review']], 202);
    }

    public function vehicle(Request $request, MembershipApplication $application, OrganizationAccess $access, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::EligibilityVerify);
        $data = $request->validate(['status' => ['required', Rule::in(['verified', 'disputed'])], 'note' => ['nullable', 'string', 'max:500']]);
        DB::transaction(function () use ($application, $actor, $data, $audit): void {
            $record = DB::table('application_vehicle_records')->where('membership_application_id', $application->id)
                ->orderByDesc('id')->lockForUpdate()->first();
            if ($record === null) {
                throw ProblemException::conflict('vehicle_record_missing', 'The application has no vehicle record.');
            }
            DB::table('application_vehicle_records')->where('id', $record->id)->update([
                'status' => $data['status'], 'verified_by_user_id' => $actor->id,
                'updated_at' => now(),
            ]);
            ApplicationEvent::query()->create([
                'membership_application_id' => $application->id, 'event' => 'vehicle_'.$data['status'],
                'note' => $data['note'] ?? null, 'actor_user_id' => $actor->id,
            ]);
            $audit->record('membership_application.vehicle_'.$data['status'], $application, null, ['status' => $data['status']], $actor);
        });

        return response()->json(['data' => ['status' => $data['status']]]);
    }
}
