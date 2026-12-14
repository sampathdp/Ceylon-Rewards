<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Actions\CreateOrganization;
use App\Modules\Organizations\Http\Requests\OrganizationRequest;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Services\SitePresenter;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class OrganizationController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,suspended,inactive'],
            'website_status' => ['nullable', 'in:draft,published,suspended,archived'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $query = Organization::query()->accessibleTo($actor)->with(['website', 'branding.logo.file', 'settings'])
            ->withCount(['memberships', 'pages', 'pages as published_pages_count' => static fn ($q) => $q->where('status', 'published')]);
        if (isset($filters['q'])) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(static fn ($q) => $q->where('name', 'like', $term)->orWhere('slug', 'like', $term)->orWhere('legal_name', 'like', $term));
        }
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['website_status'])) {
            $query->whereHas('website', static fn ($q) => $q->where('status', $filters['website_status']));
        }
        $page = $query->orderByDesc('is_platform')->orderBy('name')->paginate((int) ($filters['per_page'] ?? 25));

        return response()->json(['data' => $page->getCollection()->map(self::view(...)), 'meta' => [
            'current_page' => $page->currentPage(), 'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(), 'total' => $page->total(),
        ]]);
    }

    public function store(OrganizationRequest $request, CreateOrganization $create): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $website = $data['website'] ?? [];
        $branding = array_filter($data['branding'] ?? [], static fn ($v): bool => $v !== null);
        unset($data['website'], $data['branding']);
        if (isset($data['status']) && $data['status'] !== 'active' && ! $actor->hasAbility(Ability::OrganizationsSuspend)) {
            unset($data['status']);
        }
        $organization = $create($actor, $data, $website, $branding);

        return response()->json(['data' => $this->detail($organization->fresh())], 201);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsView);

        return response()->json(['data' => $this->detail($organization)]);
    }

    public function update(OrganizationRequest $request, Organization $organization, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationsUpdate);
        $data = $request->validated();
        $slug = $data['slug'] ?? null;
        $status = $data['status'] ?? null;
        unset($data['slug'], $data['status']);

        if ($slug !== null && $slug !== $organization->slug) {
            if (! $actor->hasAbility(Ability::OrganizationsManage)) {
                throw ProblemException::forbidden('slug_change_forbidden', 'Only central administrators can change an organization address.');
            }
            if ($organization->is_platform) {
                throw ProblemException::conflict('platform_organization', 'The Ceylon Rewards platform organization cannot be renamed.');
            }
        }
        if ($status !== null && $status !== $organization->status) {
            if (! $actor->hasAbility(Ability::OrganizationsSuspend)) {
                throw ProblemException::forbidden('status_change_forbidden', 'You cannot change the status of this organization.');
            }
            if ($organization->is_platform) {
                throw ProblemException::conflict('platform_organization', 'The Ceylon Rewards platform organization must remain active.');
            }
        }

        DB::transaction(function () use ($organization, $data, $slug, $status, $actor, $audit, $cache): void {
            $before = $organization->only(['name', 'slug', 'status']);
            $organization->fill($data);
            if ($slug !== null) {
                $organization->forceFill(['slug' => $slug]);
            }
            if ($status !== null) {
                $organization->forceFill(['status' => $status]);
            }
            $changed = array_keys($organization->getDirty());
            $organization->save();
            $cache->bump($organization);
            $audit->record('organization.updated', $organization, $before, [
                'changed' => $changed, 'slug' => $organization->slug, 'status' => $organization->status,
            ], $actor);
            if ($status !== null && $status !== $before['status']) {
                $audit->record('organization.status_changed', $organization, ['status' => $before['status']], ['status' => $status], $actor);
            }
        });

        return response()->json(['data' => $this->detail($organization->fresh())]);
    }

    /** @return array<string, mixed> */
    public static function view(Organization $o): array
    {
        $website = $o->website;

        return [
            'id' => $o->public_id, 'slug' => $o->slug, 'name' => $o->name, 'legal_name' => $o->legal_name,
            'status' => $o->status, 'is_platform' => $o->is_platform,
            'website' => $website === null ? null : [
                'status' => $website->status, 'path' => '/'.$o->slug, 'display_name' => $website->display_name,
                'published_at' => $website->published_at?->toIso8601ZuluString(),
            ],
            'logo_url' => $o->branding?->logo?->url(),
            'primary_color' => $o->branding?->color_primary,
            'secondary_color' => $o->branding?->color_secondary,
            'registration_enabled' => (bool) $o->settings?->registration_enabled,
            'memberships_count' => $o->memberships_count ?? null,
            'pages_count' => $o->pages_count ?? null,
            'published_pages_count' => $o->published_pages_count ?? null,
            'updated_at' => $o->updated_at?->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, mixed> */
    private function detail(Organization $organization): array
    {
        $organization->load(['website', 'settings', 'branding.logo.file'])
            ->loadCount(['memberships', 'pages', 'pages as published_pages_count' => static fn ($q) => $q->where('status', 'published')]);

        return [
            ...self::view($organization),
            'description' => $organization->description, 'email' => $organization->email,
            'phone' => $organization->phone, 'website_url' => $organization->website_url,
            'address' => $organization->address,
            'created_at' => $organization->created_at?->toIso8601ZuluString(),
            'stats' => [
                'active_memberships' => $organization->memberships()->where('status', 'active')->count(),
                'pending_applications' => MembershipApplication::query()->where('organization_id', $organization->id)
                    ->whereIn('status', ['submitted', 'pending_review', 'additional_information_required'])->count(),
                'partners' => DB::table('organization_partner_assignments')->where('organization_id', $organization->id)->count(),
                'offers' => DB::table('organization_offer_assignments')->where('organization_id', $organization->id)->count(),
                'administrators' => DB::table('organization_user_assignments')->where('organization_id', $organization->id)->count(),
            ],
            'branding' => app(SitePresenter::class)->branding($organization->branding),
        ];
    }
}
