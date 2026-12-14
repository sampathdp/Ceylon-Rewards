<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationMembershipSettings;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Organization membership policy (formerly programme configuration) and the organization's plans. */
final class MembershipSettingsController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function show(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsView);

        return response()->json(['data' => self::view($organization->settings()->firstOrFail())]);
    }

    public function update(Request $request, Organization $organization, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsManage);
        $settings = $organization->settings()->firstOrFail();
        $data = $request->validate([
            'registration_enabled' => ['required', 'boolean'],
            'number_prefix' => ['required', 'string', 'max:12', 'regex:~^[A-Z0-9/-]+$~', Rule::unique('organization_membership_settings', 'number_prefix')->ignore($settings->id)],
            'number_padding' => ['required', 'integer', 'between:3,8'],
            'validity_months' => ['required', 'integer', 'between:1,120'],
            'approval_sla_working_hours' => ['required', 'integer', 'between:1,720'],
            'eligibility_fields' => ['present', 'array', 'max:20'],
            'eligibility_fields.*.key' => ['required', 'string', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,39}$/'],
            'eligibility_fields.*.label' => ['required', 'string', 'max:80'],
            'eligibility_fields.*.type' => ['required', Rule::in(['text', 'date', 'number', 'document'])],
            'eligibility_fields.*.required' => ['required', 'boolean'],
            'landing_content' => ['nullable', 'array:heading,body'],
            'landing_content.heading' => ['nullable', 'string', 'max:150'],
            'landing_content.body' => ['nullable', 'string', 'max:2000'],
            'benefits' => ['nullable', 'array', 'max:20'],
            'benefits.*.title' => ['required', 'string', 'max:100'],
            'benefits.*.text' => ['nullable', 'string', 'max:400'],
            'terms' => ['nullable', 'string', 'max:20000'],
        ]);
        if ($organization->is_platform && ! $data['registration_enabled']) {
            throw ProblemException::conflict('general_registration_required', 'Registration for the Ceylon Rewards platform must remain open.');
        }
        // Issued numbers must never be reinterpreted: the format is fixed once a number exists.
        if ($settings->next_number > 1 && ($data['number_prefix'] !== $settings->number_prefix || (int) $data['number_padding'] !== $settings->number_padding)) {
            throw ProblemException::conflict('number_format_locked', 'The membership number format is already in use and cannot change.');
        }
        $data['eligibility_fields'] = array_map(static fn (array $f): array => [
            'key' => $f['key'], 'label' => $f['label'], 'type' => $f['type'], 'required' => (bool) $f['required'],
        ], $data['eligibility_fields']);

        DB::transaction(function () use ($settings, $data, $organization, $actor, $audit, $cache): void {
            $settings->fill($data);
            $changed = array_keys($settings->getDirty());
            $settings->save();
            $cache->bump($organization);
            $audit->record('organization.membership_settings_updated', $organization, null, [
                'changed' => $changed, 'registration_enabled' => $settings->registration_enabled,
            ], $actor);
        });

        return response()->json(['data' => self::view($settings->fresh())]);
    }

    public function plans(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsView);

        return response()->json(['data' => $organization->plans()->orderBy('sort_order')->orderBy('id')->get()->map(self::plan(...))]);
    }

    public function storePlan(Request $request, Organization $organization, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsManage);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('membership_plans', 'code')],
            ...$this->planRules(),
        ]);
        $settings = $organization->settings()->firstOrFail();
        $plan = DB::transaction(function () use ($organization, $data, $settings, $actor, $audit, $cache): MembershipPlan {
            $plan = new MembershipPlan([...$data, 'duration_months' => $data['duration_months'] ?? $settings->validity_months,
                'is_active' => $data['is_active'] ?? true]);
            $plan->forceFill(['organization_id' => $organization->id])->save();
            $cache->bump($organization);
            $audit->record('organization.plan_created', $organization, null, ['plan_code' => $plan->code], $actor);

            return $plan;
        });

        return response()->json(['data' => self::plan($plan)], 201);
    }

    public function updatePlan(Request $request, Organization $organization, string $plan, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsManage);
        $model = $organization->plans()->where('public_id', $plan)->firstOrFail();
        $data = $request->validate($this->planRules());
        DB::transaction(function () use ($model, $data, $organization, $actor, $audit, $cache): void {
            $model->fill($data)->save();
            $cache->bump($organization);
            $audit->record('organization.plan_updated', $organization, null, ['plan_code' => $model->code, 'is_active' => $model->is_active], $actor);
        });

        return response()->json(['data' => self::plan($model->fresh())]);
    }

    /** @return array<string, mixed> */
    private function planRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price_minor' => ['required', 'integer', 'min:0', 'max:100000000'],
            'currency' => ['required', 'string', 'size:3', 'regex:/^[A-Z]{3}$/'],
            'duration_months' => ['sometimes', 'integer', 'between:1,120'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'between:0,1000'],
        ];
    }

    /** @return array<string, mixed> */
    public static function view(OrganizationMembershipSettings $s): array
    {
        return [
            'registration_enabled' => $s->registration_enabled, 'number_prefix' => $s->number_prefix,
            'card_prefix' => $s->card_prefix,
            'number_padding' => $s->number_padding, 'number_format_locked' => $s->next_number > 1,
            'validity_months' => $s->validity_months, 'approval_sla_working_hours' => $s->approval_sla_working_hours,
            'eligibility_fields' => $s->eligibility_fields ?? [], 'landing_content' => $s->landing_content,
            'benefits' => $s->benefits ?? [], 'terms' => $s->terms,
        ];
    }

    /** @return array<string, mixed> */
    public static function plan(MembershipPlan $p): array
    {
        return [
            'id' => $p->public_id, 'code' => $p->code, 'name' => $p->name, 'description' => $p->description,
            'duration_months' => $p->duration_months, 'price_minor' => $p->price_minor, 'currency' => $p->currency,
            'is_active' => $p->is_active, 'sort_order' => $p->sort_order,
        ];
    }
}
