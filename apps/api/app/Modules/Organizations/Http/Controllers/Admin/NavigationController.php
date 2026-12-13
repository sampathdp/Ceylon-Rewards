<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationNavigationItem;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Support\SafeLink;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Header and footer menus. The whole list is replaced in one transaction, in the order given. */
final class NavigationController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function show(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationNavigationView);
        abort_if($organization->is_platform, 404);

        return response()->json(['data' => $this->view($organization)]);
    }

    public function update(Request $request, Organization $organization, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationNavigationManage);
        abort_if($organization->is_platform, 404);
        if ($organization->website()->where('status', 'archived')->exists()) {
            throw ProblemException::conflict('website_archived', 'Restore this archived website before editing it.');
        }
        $data = $request->validate([
            'items' => ['present', 'array', 'max:40'],
            'items.*.label' => ['required', 'string', 'max:40'],
            'items.*.placement' => ['required', Rule::in(['header', 'footer'])],
            'items.*.page_id' => ['nullable', 'string', 'size:26'],
            'items.*.url' => ['nullable', 'string', 'max:'.SafeLink::MAX],
            'items.*.is_visible' => ['required', 'boolean'],
            'items.*.open_in_new_tab' => ['required', 'boolean'],
        ]);
        $pages = $organization->pages()->pluck('id', 'public_id');
        $counts = ['header' => 0, 'footer' => 0];
        $rows = [];
        foreach ($data['items'] as $i => $item) {
            $pageId = $item['page_id'] ?? null;
            $url = isset($item['url']) ? trim($item['url']) : null;
            if (($pageId === null) === ($url === null || $url === '')) {
                throw ValidationException::withMessages(["items.{$i}" => 'Link each item to a page or to an address, not both.']);
            }
            if ($pageId !== null && ! $pages->has($pageId)) {
                throw ValidationException::withMessages(["items.{$i}.page_id" => 'Choose one of this website\'s pages.']);
            }
            if ($pageId === null && ! SafeLink::valid((string) $url)) {
                throw ValidationException::withMessages(["items.{$i}.url" => 'Use a web address (https://...) or a page path (/...).']);
            }
            if (++$counts[$item['placement']] > 20) {
                throw ValidationException::withMessages(['items' => 'Each menu can hold at most 20 items.']);
            }
            $rows[] = [
                'placement' => $item['placement'], 'label' => trim($item['label']),
                'organization_page_id' => $pageId === null ? null : $pages[$pageId],
                'url' => $pageId === null ? $url : null, 'is_visible' => $item['is_visible'],
                'open_in_new_tab' => $item['open_in_new_tab'], 'sort_order' => $counts[$item['placement']] - 1,
            ];
        }

        DB::transaction(function () use ($organization, $rows, $actor, $audit, $cache): void {
            $organization->navigationItems()->delete();
            foreach ($rows as $row) {
                $organization->navigationItems()->create($row);
            }
            $cache->bump($organization);
            $audit->record('organization_navigation.updated', $organization, null, ['items' => count($rows)], $actor);
        });

        return response()->json(['data' => $this->view($organization)]);
    }

    /** @return array<string, mixed> */
    private function view(Organization $organization): array
    {
        return [
            'items' => $organization->navigationItems()->with('page:id,public_id,title,slug,status,is_visible')
                ->orderBy('placement')->orderBy('sort_order')->orderBy('id')->get()
                ->map(static fn (OrganizationNavigationItem $i): array => [
                    'id' => $i->public_id, 'label' => $i->label, 'placement' => $i->placement,
                    'page_id' => $i->page?->public_id, 'page_title' => $i->page?->title,
                    'page_published' => $i->page === null ? null : ($i->page->status === 'published' && $i->page->is_visible),
                    'url' => $i->url, 'is_visible' => $i->is_visible, 'open_in_new_tab' => $i->open_in_new_tab,
                ])->all(),
            'pages' => $organization->pages()->orderBy('sort_order')->get(['public_id', 'title', 'slug', 'status'])
                ->map(static fn ($p): array => ['id' => $p->public_id, 'title' => $p->title, 'slug' => $p->slug, 'status' => $p->status])->all(),
        ];
    }
}
