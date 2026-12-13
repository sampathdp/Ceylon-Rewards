<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Enums\MediaVisibility;
use App\Modules\Media\Services\ImageStore;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationBranding;
use App\Modules\Organizations\Models\OrganizationMedia;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Support\BlockSchema;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The organization media library. Files are re-encoded public images under organizations/{public_id}/.
 * Entries are always looked up through the organization in the URL, so another tenant's media is a 404.
 */
final class MediaController
{
    public function __construct(private readonly OrganizationAccess $access) {}

    public function index(Request $request, Organization $organization): JsonResponse
    {
        $this->authorize($request, $organization, Ability::OrganizationMediaView);
        $data = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = $organization->media()->with('file')->orderByDesc('id');
        if (isset($data['q'])) {
            $term = '%'.addcslashes($data['q'], '%_\\').'%';
            $query->where(static fn ($q) => $q->where('title', 'like', $term)->orWhere('alt_text', 'like', $term));
        }
        $page = $query->paginate(48);
        $used = $this->usedIds($organization);

        return response()->json(['data' => $page->getCollection()->map(fn (OrganizationMedia $m): array => $this->view($m, $used)),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total()]]);
    }

    public function store(Request $request, Organization $organization, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationMediaManage);
        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'title' => ['nullable', 'string', 'max:120'],
            'alt_text' => ['nullable', 'string', 'max:250'],
        ]);
        $store = new ImageStore('public_media');
        $file = $store->storeContained($request->file('file'), 'organizations/'.$organization->public_id, 2400, $actor, 'file', MediaVisibility::Public);
        try {
            $media = DB::transaction(function () use ($organization, $file, $data, $actor, $audit): OrganizationMedia {
                $media = new OrganizationMedia(['title' => $data['title'] ?? null, 'alt_text' => $data['alt_text'] ?? null]);
                $media->forceFill(['organization_id' => $organization->id, 'media_file_id' => $file->id, 'uploaded_by_user_id' => $actor->id])->save();
                $audit->record('organization_media.uploaded', $media, null, ['organization' => $organization->public_id], $actor);

                return $media;
            });
        } catch (Throwable $e) {
            $store->delete($file);
            throw $e;
        }

        return response()->json(['data' => $this->view($media->load('file'), [])], 201);
    }

    public function update(Request $request, Organization $organization, string $media, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationMediaManage);
        $model = $organization->media()->with('file')->where('public_id', $media)->firstOrFail();
        $data = $request->validate(['title' => ['nullable', 'string', 'max:120'], 'alt_text' => ['nullable', 'string', 'max:250']]);
        $model->fill($data)->save();
        $audit->record('organization_media.updated', $model, null, ['changed' => array_keys($data)], $actor);

        return response()->json(['data' => $this->view($model, $this->usedIds($organization))]);
    }

    public function destroy(Request $request, Organization $organization, string $media, AuditLogger $audit): JsonResponse
    {
        $actor = $this->authorize($request, $organization, Ability::OrganizationMediaManage);
        $model = $organization->media()->with('file')->where('public_id', $media)->firstOrFail();
        if (in_array($model->public_id, $this->usedIds($organization), true)) {
            throw ProblemException::conflict('media_in_use', 'This image is used by the branding or a page. Remove it there first.');
        }
        $file = $model->file;
        DB::transaction(function () use ($model, $actor, $audit, $organization): void {
            $audit->record('organization_media.deleted', $model, ['organization' => $organization->public_id], null, $actor);
            $model->delete();
        });
        if ($file !== null) {
            (new ImageStore($file->disk))->delete($file);
        }

        return response()->json(null, 204);
    }

    /**
     * Public ids referenced by branding or by any page, draft or published.
     *
     * @return list<string>
     */
    private function usedIds(Organization $organization): array
    {
        $ids = [];
        $branding = $organization->branding()->first();
        $internal = [];
        if ($branding !== null) {
            foreach (OrganizationBranding::ASSETS as $asset) {
                $internal[] = $branding->getAttribute($asset.'_media_id');
            }
        }
        foreach ($organization->pages()->get(['blocks', 'published_blocks', 'og_image_media_id']) as $page) {
            $ids = [...$ids, ...BlockSchema::mediaIds($page->blocks), ...BlockSchema::mediaIds($page->published_blocks)];
            $internal[] = $page->og_image_media_id;
        }
        $internal = array_values(array_filter($internal));
        if ($internal !== []) {
            $ids = [...$ids, ...$organization->media()->whereIn('id', $internal)->pluck('public_id')->all()];
        }

        return array_values(array_unique($ids));
    }

    private function authorize(Request $request, Organization $organization, Ability $ability): User
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, $ability);
        abort_if($organization->is_platform, 404);

        return $actor;
    }

    /**
     * @param  list<string>  $used
     * @return array<string, mixed>
     */
    private function view(OrganizationMedia $m, array $used): array
    {
        return [
            ...$m->toImage(), 'title' => $m->title, 'alt_text' => $m->alt_text,
            'size_bytes' => $m->file?->size_bytes, 'mime_type' => $m->file?->mime_type,
            'in_use' => in_array($m->public_id, $used, true),
            'created_at' => $m->created_at?->toIso8601ZuluString(),
        ];
    }
}
