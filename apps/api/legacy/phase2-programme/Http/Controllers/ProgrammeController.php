<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Http\Requests\ProgrammeRequest;
use App\Modules\Corporate\Models\CorporateOrganization;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ProgrammeController
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $programmes = MembershipProgramme::query()->accessibleTo($actor)->with(['organization:id,public_id,name,status', 'logo:id,public_id,disk,path,visibility'])
            ->withCount('memberships')->orderBy('name')->paginate(25);

        return response()->json(['data' => $programmes->getCollection()->map(self::view(...)), 'meta' => [
            'current_page' => $programmes->currentPage(), 'last_page' => $programmes->lastPage(),
            'per_page' => $programmes->perPage(), 'total' => $programmes->total(),
        ]]);
    }

    public function show(Request $request, MembershipProgramme $programme): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $programme = MembershipProgramme::query()->accessibleTo($actor)->whereKey($programme->id)
            ->with(['organization:id,public_id,name,status', 'logo:id,public_id,disk,path,visibility'])->withCount('memberships')->firstOrFail();

        return response()->json(['data' => self::view($programme)]);
    }

    public function store(ProgrammeRequest $request, AuditLogger $audit): JsonResponse
    {
        $data = $this->attributes($request);
        $status = $data['status'];
        unset($data['status']);
        $programme = new MembershipProgramme($data);
        $programme->forceFill(['status' => $status])->save();
        /** @var User $actor */
        $actor = $request->user();
        $audit->record('membership_programme.created', $programme, null, ['slug' => $programme->slug], $actor);

        return response()->json(['data' => self::view($programme->load('organization', 'logo'))], 201);
    }

    public function update(ProgrammeRequest $request, MembershipProgramme $programme, AuditLogger $audit): JsonResponse
    {
        $data = $this->attributes($request);
        if ($programme->slug === 'ceylon-rewards' && ($data['status'] !== 'active' || ! $data['registration_enabled'])) {
            throw ProblemException::conflict('general_programme_required', 'The general programme must remain available.');
        }
        // Number format is immutable after allocation; old numbers must never be reinterpreted.
        if ($programme->next_number > 1 && ($data['number_prefix'] !== $programme->number_prefix || (int) $data['number_padding'] !== $programme->number_padding)) {
            throw ProblemException::conflict('number_format_locked', 'Create a new programme to change a number format already in use.');
        }
        $status = $data['status'];
        unset($data['status']);
        $programme->fill($data);
        $programme->forceFill(['status' => $status])->save();
        /** @var User $actor */
        $actor = $request->user();
        $audit->record('membership_programme.updated', $programme, null, ['slug' => $programme->slug, 'status' => $programme->status], $actor);

        return response()->json(['data' => self::view($programme->load('organization', 'logo'))]);
    }

    public function publicIndex(): JsonResponse
    {
        $programmes = MembershipProgramme::query()->with(['organization', 'logo'])->where('status', 'active')->where('registration_enabled', true)
            ->orderBy('name')->get()->filter(fn (MembershipProgramme $p): bool => $p->acceptsApplications());

        return response()->json(['data' => $programmes->map(fn (MembershipProgramme $p): array => [
            'slug' => $p->slug, 'name' => $p->name, 'description' => $p->description,
            'primary_color' => $p->primary_color, 'secondary_color' => $p->secondary_color,
            'logo_url' => $p->logo?->publicUrl(), 'landing_content' => $p->landing_content,
            'eligibility_fields' => $p->eligibility_fields ?? [],
        ])->values()]);
    }

    /** @return array<string, mixed> */
    private function attributes(ProgrammeRequest $request): array
    {
        $data = $request->validated();
        $publicId = $data['organization_id'] ?? null;
        unset($data['organization_id']);
        $data['corporate_organization_id'] = $publicId === null ? null : CorporateOrganization::query()->where('public_id', $publicId)->value('id');

        return $data;
    }

    /** @return array<string, mixed> */
    private static function view(MembershipProgramme $p): array
    {
        return [
            'id' => $p->public_id, 'slug' => $p->slug, 'code' => $p->code,
            'organization' => $p->organization === null ? null : ['id' => $p->organization->public_id, 'name' => $p->organization->name],
            'name' => $p->name, 'description' => $p->description, 'status' => $p->status,
            'registration_enabled' => $p->registration_enabled, 'primary_color' => $p->primary_color,
            'secondary_color' => $p->secondary_color, 'logo_url' => $p->logo?->publicUrl(),
            'landing_content' => $p->landing_content, 'eligibility_fields' => $p->eligibility_fields ?? [],
            'number_prefix' => $p->number_prefix, 'number_padding' => $p->number_padding,
            'validity_months' => $p->validity_months, 'approval_sla_working_hours' => $p->approval_sla_working_hours,
            'memberships_count' => $p->memberships_count ?? null,
        ];
    }
}
