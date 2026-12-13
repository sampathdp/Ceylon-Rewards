<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Http\Requests\ProgrammeAssignmentsRequest;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class ProgrammeAssignmentsController
{
    public function show(MembershipProgramme $programme): JsonResponse
    {
        return response()->json(['data' => [
            'partners' => DB::table('programme_partner_assignments')->join('partners', 'partners.id', '=', 'partner_id')
                ->where('membership_programme_id', $programme->id)->pluck('partners.public_id'),
            'offers' => DB::table('programme_offer_assignments')->join('partner_offers', 'partner_offers.id', '=', 'partner_offer_id')
                ->where('membership_programme_id', $programme->id)->pluck('partner_offers.public_id'),
            'admins' => DB::table('programme_user_assignments')->join('users', 'users.id', '=', 'admin_user_id')
                ->where('membership_programme_id', $programme->id)->get(['users.public_id as user_id', 'role']),
        ]]);
    }

    public function update(ProgrammeAssignmentsRequest $request, MembershipProgramme $programme, AuditLogger $audit): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $partners = DB::table('partners')->whereIn('public_id', $data['partner_ids'])->pluck('id')->all();
        $offers = DB::table('partner_offers')->whereIn('public_id', $data['offer_ids'])->pluck('id')->all();
        if (DB::table('partner_offers')->whereIn('id', $offers)->whereNotIn('partner_id', $partners)->exists()) {
            throw ProblemException::conflict('offer_partner_missing', 'Assign each offer\'s partner to the programme first.');
        }
        $admins = User::query()->whereIn('public_id', array_column($data['admins'], 'user_id'))->get()->keyBy('public_id');
        foreach ($data['admins'] as $assignment) {
            $user = $admins[$assignment['user_id']] ?? null;
            if (! $user?->hasAbility(Ability::ProgrammesView)
                || ($assignment['role'] === 'hr' && ! $user->hasAbility(Ability::EligibilityVerify))) {
                throw ProblemException::conflict('assignment_role_missing', 'Assign the corresponding admin role before programme access.');
            }
        }
        DB::transaction(function () use ($programme, $partners, $offers, $admins, $data, $actor, $audit): void {
            DB::table('programme_partner_assignments')->where('membership_programme_id', $programme->id)->delete();
            DB::table('programme_offer_assignments')->where('membership_programme_id', $programme->id)->delete();
            DB::table('programme_user_assignments')->where('membership_programme_id', $programme->id)->delete();
            $now = now();
            foreach ($partners as $id) {
                DB::table('programme_partner_assignments')->insert(['membership_programme_id' => $programme->id, 'partner_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach ($offers as $id) {
                DB::table('programme_offer_assignments')->insert(['membership_programme_id' => $programme->id, 'partner_offer_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
            }
            foreach ($data['admins'] as $assignment) {
                DB::table('programme_user_assignments')->insert([
                    'membership_programme_id' => $programme->id, 'admin_user_id' => $admins[$assignment['user_id']]->id,
                    'role' => $assignment['role'], 'assigned_by_user_id' => $actor->id,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
            $audit->record('membership_programme.assignments_updated', $programme, null, [
                'partners' => count($partners), 'offers' => count($offers), 'admins' => count($data['admins']),
            ], $actor);
        });

        return $this->show($programme);
    }
}
