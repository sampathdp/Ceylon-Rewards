<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Corporate\Http\Requests\ReviewApplicationRequest;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Corporate\Services\ApplicationWorkflow;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminApplicationController
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $query = MembershipApplication::query()->with(['organization', 'customer.customerProfile'])->orderByDesc('id');
        if (! $actor->hasAbility(Ability::OrganizationsManage)) {
            $query->whereIn('organization_id', DB::table('organization_user_assignments')
                ->select('organization_id')->where('admin_user_id', $actor->id));
        }
        if ($request->filled('organization')) {
            $id = Organization::query()->where('public_id', $request->string('organization'))->value('id');
            $query->where('organization_id', $id ?? 0);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        $page = $query->paginate(25);

        return response()->json(['data' => $page->getCollection()->map(static fn (MembershipApplication $a): array => [
            'id' => $a->public_id, 'reference' => $a->reference, 'status' => $a->status,
            'organization' => ['id' => $a->organization->public_id, 'slug' => $a->organization->slug, 'name' => $a->organization->name],
            'programme' => $a->organization->name, // deprecated alias: the organization name
            'customer' => $a->customer->customerProfile?->fullName(),
            'submitted_at' => $a->submitted_at?->toIso8601ZuluString(),
        ]), 'meta' => ['total' => $page->total(), 'current_page' => $page->currentPage(), 'last_page' => $page->lastPage()]]);
    }

    public function show(Request $request, MembershipApplication $application, OrganizationAccess $access): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::ApplicationsView);
        $application->load(['organization', 'customer.customerProfile', 'documents', 'membership', 'events' => static fn ($q) => $q->with('actor:id,public_id')->orderBy('id')]);
        $view = MyApplicationController::view($application);
        $view['customer'] = ['id' => $application->customer->public_id, 'name' => $application->customer->customerProfile?->fullName()];
        $view['history'] = $application->events->map(static fn ($e): array => [
            'event' => $e->event, 'from' => $e->from_status, 'to' => $e->to_status,
            'note' => $e->note, 'actor_id' => $e->actor?->public_id,
            'at' => $e->created_at->toIso8601ZuluString(),
        ])->all();

        return response()->json(['data' => $view]);
    }

    public function review(ReviewApplicationRequest $request, MembershipApplication $application, OrganizationAccess $access, ApplicationWorkflow $workflow): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $application->organization_id, Ability::ApplicationsReview);
        $data = $request->validated();
        $plan = isset($data['plan_id']) ? MembershipPlan::query()->where('public_id', $data['plan_id'])->firstOrFail() : null;
        $application = $workflow->review($actor, $application, $data['decision'], $data['note'] ?? null, $plan);

        return response()->json(['data' => MyApplicationController::view($application->load(['organization', 'documents', 'membership']))]);
    }
}
