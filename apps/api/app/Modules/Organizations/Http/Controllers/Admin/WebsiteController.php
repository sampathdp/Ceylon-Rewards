<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationWebsite;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Services\SitePresenter;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Website settings, lifecycle (publish / unpublish / suspend / archive) and draft preview. */
final class WebsiteController
{
    public function __construct(private readonly OrganizationAccess $access, private readonly SiteCache $cache) {}

    /** The "Organization Websites" dashboard: every website the actor may see. */
    public function index(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $filters = $request->validate(['status' => ['nullable', Rule::in(OrganizationWebsite::STATUSES)], 'page' => ['nullable', 'integer', 'min:1']]);
        $sites = Organization::query()->accessibleTo($actor)->where('is_platform', false)
            ->when($filters['status'] ?? null, static fn ($q, string $status) => $q->whereHas('website', static fn ($w) => $w->where('status', $status)))
            ->with(['website', 'branding.logo.file'])
            ->withCount(['pages', 'pages as published_pages_count' => static fn ($q) => $q->where('status', 'published'),
                'pages as changed_pages_count' => static fn ($q) => $q->where('has_unpublished_changes', true)])
            ->orderBy('name')->paginate(50);

        return response()->json(['data' => $sites->getCollection()->map(static fn (Organization $o): array => [
            ...OrganizationController::view($o),
            'draft_pages_count' => (int) $o->pages_count - (int) $o->published_pages_count,
            'changed_pages_count' => (int) $o->changed_pages_count,
            'website_updated_at' => $o->website?->updated_at?->toIso8601ZuluString(),
        ]), 'meta' => ['current_page' => $sites->currentPage(), 'last_page' => $sites->lastPage(), 'total' => $sites->total()]]);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize($request, $organization, Ability::OrganizationWebsitesView);

        return response()->json(['data' => $this->view($organization)]);
    }

    public function update(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationWebsitesManage);
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'default_language' => ['required', Rule::in(['en', 'si', 'ta'])],
            'contact_email' => ['nullable', 'email:rfc', 'max:190'],
            'contact_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\s-]+$/'],
            'contact_address' => ['nullable', 'string', 'max:500'],
            'seo_title' => ['nullable', 'string', 'max:150'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'social_links' => ['present', 'array', 'max:8'],
            'social_links.*.platform' => ['required', Rule::in(['facebook', 'instagram', 'linkedin', 'x', 'youtube', 'tiktok', 'whatsapp', 'website'])],
            'social_links.*.url' => ['required', 'string', 'max:500', 'url:https'],
        ]);
        $website = $this->website($organization);
        $this->editable($website);
        DB::transaction(function () use ($website, $data, $organization, $actor, $audit): void {
            $website->fill($data);
            $changed = array_keys($website->getDirty());
            $website->save();
            $this->cache->bump($organization);
            $audit->record('organization_website.updated', $organization, null, ['changed' => $changed], $actor);
        });

        return response()->json(['data' => $this->view($organization)]);
    }

    public function publish(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationWebsitesPublish);
        DB::transaction(function () use ($organization, $actor, $audit): void {
            $website = OrganizationWebsite::query()->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            if (! in_array($website->status, ['draft', 'published'], true)) {
                throw ProblemException::conflict('website_not_publishable', 'A suspended or archived website must be restored before publishing.');
            }
            if (! $organization->pages()->where('template', 'home')->where('status', 'published')->exists()) {
                throw ProblemException::conflict('home_page_unpublished', 'Publish the home page before publishing the website.');
            }
            $from = $website->status;
            $website->forceFill(['status' => 'published', 'published_at' => now(), 'published_by_user_id' => $actor->id])->save();
            $this->cache->bump($organization);
            $audit->record('organization_website.published', $organization, ['status' => $from], ['status' => 'published'], $actor);
        });

        return response()->json(['data' => $this->view($organization)]);
    }

    public function unpublish(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationWebsitesPublish);

        return $this->transition($organization, 'draft', ['published'], $actor, $audit, 'organization_website.unpublished');
    }

    /** Suspend, archive or restore (back to draft): a platform-level decision. */
    public function status(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationsSuspend);
        $data = $request->validate(['status' => ['required', Rule::in(['draft', 'suspended', 'archived'])]]);

        return $this->transition($organization, $data['status'], ['draft', 'published', 'suspended', 'archived'], $actor, $audit, 'organization_website.status_changed');
    }

    /** The whole site in draft mode: draft pages, working copies, every navigation target. */
    public function preview(Request $request, Organization $organization, SitePresenter $presenter): JsonResponse
    {
        $this->authorize($request, $organization, Ability::OrganizationPagesView);
        $data = $request->validate(['page' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']]);
        $page = $presenter->page($organization, $data['page'] ?? 'home', true);
        abort_if($page === null, 404);

        return response()->json(['data' => ['site' => $presenter->site($organization, true), 'page' => $page,
            'membership' => $presenter->membership($organization)]])->header('Cache-Control', 'private, no-store');
    }

    /** @param list<string> $from */
    private function transition(Organization $organization, string $to, array $from, User $actor, AuditLogger $audit, string $action): JsonResponse
    {
        DB::transaction(function () use ($organization, $to, $from, $actor, $audit, $action): void {
            $website = OrganizationWebsite::query()->where('organization_id', $organization->id)->lockForUpdate()->firstOrFail();
            if (! in_array($website->status, $from, true)) {
                throw ProblemException::conflict('website_status_invalid', 'The website cannot change to that status now.');
            }
            $before = $website->status;
            $website->forceFill(['status' => $to])->save();
            $this->cache->bump($organization);
            $audit->record($action, $organization, ['status' => $before], ['status' => $to], $actor);
        });

        return response()->json(['data' => $this->view($organization)]);
    }

    private function authorize(Request $request, Organization $organization, Ability $ability): User
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, $ability);
        abort_if($organization->is_platform, 404);

        return $actor;
    }

    private function website(Organization $organization): OrganizationWebsite
    {
        return $organization->website()->firstOrFail();
    }

    private function editable(OrganizationWebsite $website): void
    {
        if ($website->status === 'archived') {
            throw ProblemException::conflict('website_archived', 'Restore this archived website before editing it.');
        }
    }

    /** @return array<string, mixed> */
    private function view(Organization $organization): array
    {
        $website = $this->website($organization);
        $pages = $organization->pages()->get(['status', 'has_unpublished_changes', 'updated_at']);

        return [
            'organization' => ['id' => $organization->public_id, 'name' => $organization->name, 'slug' => $organization->slug, 'status' => $organization->status],
            'status' => $website->status, 'path' => '/'.$organization->slug,
            'public' => $website->status === 'published' && $organization->isActive(),
            'display_name' => $website->display_name, 'tagline' => $website->tagline,
            'default_language' => $website->default_language, 'contact_email' => $website->contact_email,
            'contact_phone' => $website->contact_phone, 'contact_address' => $website->contact_address,
            'social_links' => $website->social_links ?? [], 'seo_title' => $website->seo_title,
            'seo_description' => $website->seo_description,
            'published_at' => $website->published_at?->toIso8601ZuluString(),
            'updated_at' => $website->updated_at?->toIso8601ZuluString(),
            'pages' => ['total' => $pages->count(), 'published' => $pages->where('status', 'published')->count(),
                'draft' => $pages->where('status', 'draft')->count(), 'changed' => $pages->where('has_unpublished_changes', true)->count()],
        ];
    }
}
