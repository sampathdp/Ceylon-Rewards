<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Corporate\Http\Requests\ApplicationRequest;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Corporate\Services\ApplicationWorkflow;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class MyApplicationController
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $applications = MembershipApplication::query()->where('customer_id', $customer->id)
            ->with(['organization.branding', 'membership:id,public_id'])
            ->orderByDesc('id')->get();

        return response()->json(['data' => $applications->map(self::view(...))]);
    }

    public function store(ApplicationRequest $request, ApplicationWorkflow $workflow): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $application = $workflow->submit($customer, $request->validated('answers'));

        return response()->json(['data' => self::view($application->load('organization.branding'))], 201);
    }

    public function show(Request $request, MembershipApplication $application): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        abort_unless($application->customer_id === $customer->id, 404);

        return response()->json(['data' => self::view($application->load(['organization.branding', 'documents', 'membership']))]);
    }

    public function resubmit(ApplicationRequest $request, MembershipApplication $application, ApplicationWorkflow $workflow): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $application = $workflow->resubmit($customer, $application, $request->validated('answers'));

        return response()->json(['data' => self::view($application->load(['organization.branding', 'documents', 'membership']))]);
    }

    /** @return array<string, mixed> */
    public static function view(MembershipApplication $application): array
    {
        return [
            'id' => $application->public_id, 'reference' => $application->reference,
            'status' => $application->status, 'reason' => $application->reason,
            'submitted_at' => $application->submitted_at?->toIso8601ZuluString(),
            'organization' => $owner = [
                'id' => $application->organization->public_id, 'slug' => $application->organization->slug,
                'name' => $application->organization->name,
                'primary_color' => $application->organization->branding->color_primary ?? '#DFB74A',
                'secondary_color' => $application->organization->branding->color_secondary ?? '#060608',
            ],
            'programme' => $owner, // deprecated alias of `organization`
            'answers' => $application->answers ?? [],
            'documents' => $application->relationLoaded('documents') ? $application->documents->map(static fn ($d): array => [
                'id' => $d->public_id, 'kind' => $d->kind, 'status' => $d->status,
                'review_note' => $d->review_note,
            ])->all() : [],
            'membership_id' => $application->relationLoaded('membership') ? $application->membership?->public_id : null,
        ];
    }
}
