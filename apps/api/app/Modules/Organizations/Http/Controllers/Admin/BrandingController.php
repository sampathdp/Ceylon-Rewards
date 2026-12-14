<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Admin;

use App\Modules\Access\Enums\Ability;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationBranding;
use App\Modules\Organizations\Services\OrganizationAccess;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Services\SitePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Logos, colours, typography and appearance tokens. Values come only from validated allow-lists. */
final class BrandingController
{
    public function __construct(private readonly OrganizationAccess $access, private readonly SitePresenter $presenter) {}

    public function show(Request $request, Organization $organization): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationBrandingView);
        abort_if($organization->is_platform, 404);

        return response()->json(['data' => $this->view($organization)]);
    }

    public function update(Request $request, Organization $organization, AuditLogger $audit, SiteCache $cache): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->access->require($actor, $organization, Ability::OrganizationBrandingManage);
        abort_if($organization->is_platform, 404);
        $hex = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $font = Rule::in(config('organizations.fonts'));
        $rules = [
            'heading_font' => ['required', $font], 'body_font' => ['required', $font], 'nav_font' => ['nullable', $font],
            'base_font_size' => ['required', 'integer', 'between:14,20'],
            'heading_scale' => ['required', 'numeric', 'between:1.1,1.6'],
            'heading_weight' => ['required', 'integer', Rule::in([500, 600, 700, 800])],
            'body_weight' => ['required', 'integer', Rule::in([300, 400, 500])],
            'border_radius' => ['required', 'integer', 'between:0,24'],
        ];
        foreach (OrganizationBranding::COLORS as $color) {
            $rules['colors.'.$color] = $hex;
        }
        foreach (OrganizationBranding::OPTIONS as $field => $options) {
            $rules[$field] = ['required', Rule::in($options)];
        }
        foreach (OrganizationBranding::ASSETS as $asset) {
            $rules['assets.'.$asset] = ['nullable', 'string', 'size:26'];
        }
        $rules['colors'] = ['required', 'array:'.implode(',', OrganizationBranding::COLORS)];
        $rules['assets'] = ['present', 'array:'.implode(',', OrganizationBranding::ASSETS)];
        $data = $request->validate($rules);

        // Logos must come from this organization's own media library.
        $ids = array_values(array_filter($data['assets']));
        $media = $organization->media()->whereIn('public_id', $ids)->pluck('id', 'public_id');
        if ($media->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['assets' => 'Choose images from this organization\'s media library.']);
        }
        $attributes = collect($data)->except(['colors', 'assets'])->all();
        foreach ($data['colors'] as $name => $value) {
            $attributes['color_'.$name] = strtoupper($value);
        }
        foreach (OrganizationBranding::ASSETS as $asset) {
            $id = $data['assets'][$asset] ?? null;
            $attributes[$asset.'_media_id'] = $id === null ? null : $media[$id];
        }

        DB::transaction(function () use ($organization, $attributes, $actor, $audit, $cache): void {
            $branding = $organization->branding()->lockForUpdate()->firstOrFail();
            $branding->fill($attributes);
            $changed = array_keys($branding->getDirty());
            $branding->save();
            $cache->bump($organization);
            $audit->record('organization_branding.updated', $organization, null, ['changed' => $changed], $actor);
        });

        return response()->json(['data' => $this->view($organization)]);
    }

    /** @return array<string, mixed> */
    private function view(Organization $organization): array
    {
        $branding = $organization->branding()->with(array_map(static fn (string $r): string => $r.'.file', array_values(OrganizationBranding::ASSET_RELATIONS)))->firstOrFail();

        return [...$this->presenter->branding($branding), 'fonts' => config('organizations.fonts'), 'options' => OrganizationBranding::OPTIONS];
    }
}
