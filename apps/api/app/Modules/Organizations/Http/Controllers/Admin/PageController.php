<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Support\BlockSchema;
use App\Modules\Organizations\Support\Slugs;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * CMS pages. Saving edits the draft only; publishing snapshots the draft for the public site.
 * Every page is loaded through the organization in the URL, so another tenant's page id is a 404.
 * Saves use optimistic locking (`lock_version`) so two editors cannot silently overwrite each other.
 */
final class PageController
{
    public function __construct(
        private readonly OrganizationAccess $access,
        private readonly BlockSchema $schema,
        private readonly SiteCache $cache,
        private readonly AuditLogger $audit,
    ) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize($request, $organization, Ability::OrganizationPagesView);

        return response()->json(['data' => $organization->pages()->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (OrganizationPage $p): array => $this->summary($organization, $p))]);
    }

    public function show(Request $request, Organization $organization, string $page): JsonResponse
    {
        $this->authorize($request, $organization, Ability::OrganizationPagesView);

        return response()->json(['data' => $this->detail($organization, $this->find($organization, $page))]);
    }

    public function store(Request $request, Organization $organization): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationPagesCreate);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'min:2', 'max:60', 'regex:'.Slugs::PAGE_PATTERN, Rule::notIn([OrganizationPage::HOME, ...Slugs::RESERVED_PAGES]),
                Rule::unique('organization_pages', 'slug')->where('organization_id', $organization->id)],
        ]);
        $blocks = [['id' => strtolower(bin2hex(random_bytes(6))), 'type' => 'hero', 'props' => ['heading' => $data['title'], 'size' => 'compact', 'align' => 'left']]];
        $page = DB::transaction(function () use ($organization, $data, $blocks, $actor): OrganizationPage {
            $page = new OrganizationPage([...$data, 'blocks' => $blocks, 'is_visible' => true,
                'sort_order' => (int) $organization->pages()->max('sort_order') + 1]);
            $page->organization()->associate($organization);
            $page->forceFill(['template' => 'custom', 'status' => 'draft', 'updated_by_user_id' => $actor->id])->save();
            $this->audit->record('organization_page.created', $page, null, ['organization' => $organization->public_id, 'slug' => $page->slug], $actor);

            return $page;
        });

        return response()->json(['data' => $this->detail($organization, $page)], 201);
    }

    public function update(Request $request, Organization $organization, string $page): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationPagesUpdate);
        $model = $this->find($organization, $page);
        $data = $request->validate([
            'lock_version' => ['required', 'integer', 'min:1'],
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['sometimes', 'string', 'min:2', 'max:60', 'regex:'.Slugs::PAGE_PATTERN, Rule::notIn(Slugs::RESERVED_PAGES),
                Rule::unique('organization_pages', 'slug')->where('organization_id', $organization->id)->ignore($model->id)],
            'seo_title' => ['nullable', 'string', 'max:150'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'og_image' => ['nullable', 'string', 'size:26'],
            'is_visible' => ['required', 'boolean'],
            'blocks' => ['present', 'array'],
        ]);
        if ($model->isHome() && (($data['slug'] ?? OrganizationPage::HOME) !== OrganizationPage::HOME || ! $data['is_visible'])) {
            throw ProblemException::conflict('home_page_fixed', 'The home page address cannot change and it cannot be hidden.');
        }
        if (! $model->isHome() && ($data['slug'] ?? $model->slug) === OrganizationPage::HOME) {
            throw ValidationException::withMessages(['slug' => 'This address is reserved for the home page.']);
        }
        $blocks = $this->schema->validate($data['blocks'], $organization);
        $og = null;
        if (! empty($data['og_image'])) {
            $og = $organization->media()->where('public_id', $data['og_image'])->value('id')
                ?? throw ValidationException::withMessages(['og_image' => 'Choose an image from this organization\'s media library.']);
        }

        DB::transaction(function () use ($model, $data, $blocks, $og, $actor, $organization): void {
            $attributes = [
                'title' => $data['title'], 'seo_title' => $data['seo_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null, 'og_image_media_id' => $og,
                'is_visible' => $data['is_visible'], 'blocks' => json_encode($blocks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'has_unpublished_changes' => true, 'updated_by_user_id' => $actor->id,
                'lock_version' => DB::raw('lock_version + 1'), 'updated_at' => now(),
            ];
            if (isset($data['slug'])) {
                $attributes['slug'] = $data['slug'];
            }
            $updated = OrganizationPage::query()->whereKey($model->id)->where('lock_version', $data['lock_version'])->update($attributes);
            if ($updated === 0) {
                throw ProblemException::conflict('page_conflict', 'Someone else saved this page since you opened it. Reload to see their changes.');
            }
            // Visibility and the address affect the public site immediately (navigation, routing).
            if ($model->is_visible !== $data['is_visible'] || (isset($data['slug']) && $data['slug'] !== $model->slug)) {
                $this->cache->bump($organization);
            }
            $this->audit->record('organization_page.updated', $model, null, ['slug' => $data['slug'] ?? $model->slug, 'blocks' => count($blocks)], $actor);
        });

        return response()->json(['data' => $this->detail($organization, $model->fresh())]);
    }

    public function publish(Request $request, Organization $organization, string $page): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationPagesPublish);
        $model = $this->find($organization, $page);
        DB::transaction(function () use ($organization, $model, $actor): void {
            $locked = OrganizationPage::query()->whereKey($model->id)->lockForUpdate()->firstOrFail();
            // Re-validate: media may have changed since the draft was saved.
            $blocks = $this->schema->validate($locked->blocks ?? [], $organization);
            $locked->forceFill([
                'status' => 'published', 'published_blocks' => $blocks, 'published_title' => $locked->title,
                'has_unpublished_changes' => false, 'published_at' => now(), 'updated_by_user_id' => $actor->id,
            ])->save();
            $this->cache->bump($organization);
            $this->audit->record('organization_page.published', $locked, null, ['slug' => $locked->slug], $actor);
        });

        return response()->json(['data' => $this->detail($organization, $model->fresh())]);
    }

    public function unpublish(Request $request, Organization $organization, string $page): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationPagesPublish);
        $model = $this->find($organization, $page);
        if ($model->isHome() && $organization->website()->where('status', 'published')->exists()) {
            throw ProblemException::conflict('home_page_required', 'Unpublish the website before unpublishing its home page.');
        }
        DB::transaction(function () use ($organization, $model, $actor): void {
            $model->forceFill(['status' => 'draft', 'published_blocks' => null, 'published_title' => null, 'has_unpublished_changes' => true])->save();
            $this->cache->bump($organization);
            $this->audit->record('organization_page.unpublished', $model, null, ['slug' => $model->slug], $actor);
        });

        return response()->json(['data' => $this->detail($organization, $model->fresh())]);
    }

    public function destroy(Request $request, Organization $organization, string $page): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationPagesDelete);
        $model = $this->find($organization, $page);
        if ($model->isHome()) {
            throw ProblemException::conflict('home_page_fixed', 'The home page cannot be deleted.');
        }
        DB::transaction(function () use ($organization, $model, $actor): void {
            $this->audit->record('organization_page.deleted', $model, ['slug' => $model->slug, 'title' => $model->title], null, $actor);
            $model->delete(); // navigation items pointing at it cascade
            $this->cache->bump($organization);
        });

        return response()->json(null, 204);
    }

    public function reorder(Request $request, Organization $organization): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationPagesUpdate);
        $data = $request->validate(['pages' => ['required', 'array', 'max:200'], 'pages.*' => ['string', 'size:26', 'distinct']]);
        $ids = $organization->pages()->whereIn('public_id', $data['pages'])->pluck('id', 'public_id');
        if ($ids->count() !== count($data['pages'])) {
            throw ValidationException::withMessages(['pages' => 'The list contains pages of another organization or unknown pages.']);
        }
        DB::transaction(function () use ($organization, $data, $ids, $actor): void {
            foreach ($data['pages'] as $order => $publicId) {
                OrganizationPage::query()->whereKey($ids[$publicId])->update(['sort_order' => $order]);
            }
            $this->cache->bump($organization);
            $this->audit->record('organization.pages_reordered', $organization, null, ['pages' => count($data['pages'])], $actor);
        });

        return $this->index($request, $organization);
    }

    private function authorize(Request $request, Organization $organization, Ability $ability): User
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, $ability);
        abort_if($organization->is_platform, 404);
        if ($ability !== Ability::OrganizationPagesView && $organization->website()->where('status', 'archived')->exists()) {
            throw ProblemException::conflict('website_archived', 'Restore this archived website before editing it.');
        }

        return $actor;
    }

    private function find(Organization $organization, string $page): OrganizationPage
    {
        return $organization->pages()->where('public_id', $page)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function summary(Organization $organization, OrganizationPage $p): array
    {
        return [
            'id' => $p->public_id, 'slug' => $p->slug, 'title' => $p->title, 'template' => $p->template,
            'path' => $p->isHome() ? '/'.$organization->slug : '/'.$organization->slug.'/'.$p->slug,
            'status' => $p->status, 'is_visible' => $p->is_visible, 'has_unpublished_changes' => $p->has_unpublished_changes,
            'sort_order' => $p->sort_order, 'published_at' => $p->published_at?->toIso8601ZuluString(),
            'updated_at' => $p->updated_at?->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, mixed> */
    private function detail(Organization $organization, OrganizationPage $p): array
    {
        $p->loadMissing('ogImage.file');

        return [
            ...$this->summary($organization, $p),
            'seo_title' => $p->seo_title, 'meta_description' => $p->meta_description,
            'og_image' => $p->ogImage?->toImage(), 'blocks' => $p->blocks ?? [], 'lock_version' => $p->lock_version,
            'block_types' => BlockSchema::types(), 'icons' => BlockSchema::ICONS,
        ];
    }
}
