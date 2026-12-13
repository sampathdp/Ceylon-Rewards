<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Http\Requests\OrganizationRequest;
use App\Modules\Corporate\Models\CorporateOrganization;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;

final class OrganizationController
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => CorporateOrganization::query()->orderBy('name')->get(['public_id', 'slug', 'name', 'description', 'status'])]);
    }

    public function store(OrganizationRequest $request, AuditLogger $audit): JsonResponse
    {
        $organization = new CorporateOrganization($request->safe()->except('status'));
        $organization->forceFill(['status' => $request->validated('status')])->save();
        /** @var User $actor */
        $actor = $request->user();
        $audit->record('corporate_organization.created', $organization, null, ['slug' => $organization->slug], $actor);

        return response()->json(['data' => $organization->only('public_id', 'slug', 'name', 'description', 'status')], 201);
    }

    public function update(OrganizationRequest $request, CorporateOrganization $organization, AuditLogger $audit): JsonResponse
    {
        $organization->fill($request->safe()->except('status'));
        $organization->forceFill(['status' => $request->validated('status')])->save();
        /** @var User $actor */
        $actor = $request->user();
        $audit->record('corporate_organization.updated', $organization, null, ['slug' => $organization->slug, 'status' => $organization->status], $actor);

        return response()->json(['data' => $organization->only('public_id', 'slug', 'name', 'description', 'status')]);
    }
}
