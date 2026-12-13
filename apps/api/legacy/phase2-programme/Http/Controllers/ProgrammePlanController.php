<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\MembershipPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class ProgrammePlanController
{
    public function index(MembershipProgramme $programme): JsonResponse
    {
        return response()->json(['data' => MembershipPlan::query()->where('membership_programme_id', $programme->id)
            ->orderBy('sort_order')->get(['public_id', 'code', 'name', 'description', 'duration_months', 'price_minor', 'currency', 'is_active'])]);
    }

    public function store(Request $request, MembershipProgramme $programme, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('membership_plans', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_minor' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
        ]);
        $plan = MembershipPlan::query()->create([
            ...$data, 'membership_programme_id' => $programme->id,
            'duration_months' => $programme->validity_months, 'is_active' => true,
        ]);
        /** @var User $actor */
        $actor = $request->user();
        $audit->record('membership_programme.plan_created', $programme, null, ['plan_code' => $plan->code], $actor);

        return response()->json(['data' => $plan->only('public_id', 'code', 'name', 'description', 'duration_months', 'price_minor', 'currency', 'is_active')], 201);
    }
}
