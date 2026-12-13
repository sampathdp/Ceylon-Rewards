<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationBranding;
use App\Modules\Organizations\Models\OrganizationMedia;
use App\Modules\Organizations\Models\OrganizationNavigationItem;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Support\BlockSchema;
use Illuminate\Support\Collection;

/**
 * Builds the website payloads shared by the public API and the admin preview. In public mode only
 * published, visible pages and their published snapshot are used; in draft mode (preview) the working
 * copies are used. Nothing here checks permissions: callers do.
 */
final class SitePresenter
{
    /** @return array<string, mixed> */
    public function site(Organization $organization, bool $draft = false): array
    {
        $organization->loadMissing(['website', 'settings', 'branding.logo.file', 'branding.logoAlt.file', 'branding.logoDark.file', 'branding.favicon.file']);
        $website = $organization->website;
        $pages = $this->pages($organization, $draft);
        $bySlug = $pages->keyBy('slug');

        $navigation = ['header' => [], 'footer' => []];
        $items = $organization->navigationItems()->with('page:id,slug,status,is_visible')
            ->where('is_visible', true)->orderBy('placement')->orderBy('sort_order')->orderBy('id')->get();
        foreach ($items as $item) {
            /** @var OrganizationNavigationItem $item */
            if ($item->page !== null) {
                if (! $bySlug->has($item->page->slug)) {
                    continue; // unpublished or hidden page: never linked publicly
                }
                $href = $this->pagePath($organization, $item->page->slug);
            } else {
                $href = (string) $item->url;
            }
            $navigation[$item->placement][] = [
                'label' => $item->label, 'href' => $href, 'external' => $item->page === null,
                'new_tab' => $item->open_in_new_tab,
            ];
        }

        return [
            'organization' => ['id' => $organization->public_id, 'slug' => $organization->slug, 'name' => $organization->name],
            'website' => [
                'status' => $website?->status, 'display_name' => $website->display_name ?? $organization->name,
                'tagline' => $website?->tagline, 'language' => $website->default_language ?? 'en',
                'contact' => ['email' => $website?->contact_email, 'phone' => $website?->contact_phone, 'address' => $website?->contact_address],
                'social_links' => $website->social_links ?? [],
                'seo' => ['title' => $website?->seo_title, 'description' => $website?->seo_description],
                'version' => $website?->content_version,
            ],
            'branding' => $this->branding($organization->branding),
            'navigation' => $navigation,
            'pages' => $pages->map(fn (OrganizationPage $p): array => [
                'slug' => $p->slug, 'path' => $this->pagePath($organization, $p->slug),
                'title' => $draft ? $p->title : ($p->published_title ?? $p->title), 'template' => $p->template,
            ])->values()->all(),
            'registration' => ['open' => $organization->acceptsApplications()],
        ];
    }

    /** @return array<string, mixed>|null */
    public function page(Organization $organization, string $slug, bool $draft = false): ?array
    {
        /** @var OrganizationPage|null $page */
        $page = $this->pages($organization, $draft)->firstWhere('slug', $slug);
        if ($page === null) {
            return null;
        }
        $blocks = $draft ? ($page->blocks ?? []) : ($page->published_blocks ?? []);
        $media = $this->media($organization, [...BlockSchema::mediaIds($blocks), ...array_filter([$page->ogImage?->public_id])]);

        return [
            'id' => $page->public_id, 'slug' => $page->slug, 'path' => $this->pagePath($organization, $page->slug),
            'template' => $page->template,
            'title' => $draft ? $page->title : ($page->published_title ?? $page->title),
            'seo' => [
                'title' => $page->seo_title, 'description' => $page->meta_description,
                'image' => $page->ogImage === null ? null : ($media[$page->ogImage->public_id] ?? null),
            ],
            'blocks' => $blocks,
            'media' => (object) $media,
            'updated_at' => ($draft ? $page->updated_at : $page->published_at)?->toIso8601ZuluString(),
        ];
    }

    /** @return array<string, mixed> */
    public function membership(Organization $organization): array
    {
        $organization->loadMissing('settings');
        $settings = $organization->settings;
        $plans = MembershipPlan::query()->where('organization_id', $organization->id)->active()
            ->with(['benefits' => static fn ($q) => $q->orderBy('sort_order')])->orderBy('sort_order')->get();

        return [
            'registration_open' => $organization->acceptsApplications(),
            'register_path' => '/register?organization='.$organization->slug,
            'validity_months' => $settings?->validity_months,
            'landing' => $settings->landing_content ?? null,
            'benefits' => $settings->benefits ?? [],
            'terms' => $settings?->terms,
            'eligibility' => array_map(static fn (array $f): array => ['label' => $f['label'], 'type' => $f['type'], 'required' => $f['required']],
                $settings->eligibility_fields ?? []),
            'plans' => $plans->map(static fn (MembershipPlan $plan): array => [
                'id' => $plan->public_id, 'name' => $plan->name, 'description' => $plan->description,
                'duration_months' => $plan->duration_months,
                'price' => ['amount' => $plan->price_minor, 'currency' => $plan->currency],
                'benefits' => $plan->benefits->pluck('body')->all(),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function branding(?OrganizationBranding $b): array
    {
        $b ??= new OrganizationBranding;
        $colors = [];
        foreach (OrganizationBranding::COLORS as $name) {
            $colors[$name] = $b->getAttribute('color_'.$name) ?? null;
        }
        $assets = [];
        foreach (['logo' => 'logo', 'logo_alt' => 'logoAlt', 'logo_dark' => 'logoDark', 'favicon' => 'favicon'] as $key => $relation) {
            $media = $b->exists ? $b->{$relation} : null;
            $assets[$key] = $media instanceof OrganizationMedia ? $media->toImage() : null;
        }

        return [
            'colors' => $colors,
            'typography' => [
                'heading_font' => $b->heading_font, 'body_font' => $b->body_font, 'nav_font' => $b->nav_font,
                'base_font_size' => $b->base_font_size, 'heading_scale' => (float) $b->heading_scale,
                'heading_weight' => $b->heading_weight, 'body_weight' => $b->body_weight,
            ],
            'appearance' => [
                'header_style' => $b->header_style, 'footer_style' => $b->footer_style, 'button_style' => $b->button_style,
                'border_radius' => $b->border_radius, 'card_style' => $b->card_style,
                'container_width' => $b->container_width, 'nav_layout' => $b->nav_layout,
            ],
            'assets' => $assets,
        ];
    }

    public function pagePath(Organization $organization, string $slug): string
    {
        return $slug === OrganizationPage::HOME ? '/'.$organization->slug : '/'.$organization->slug.'/'.$slug;
    }

    /** @return Collection<int, OrganizationPage> */
    private function pages(Organization $organization, bool $draft): Collection
    {
        $query = $organization->pages()->with('ogImage.file')->orderBy('sort_order')->orderBy('id');
        if (! $draft) {
            $query->where('status', 'published')->where('is_visible', true);
        }

        return $query->get();
    }

    /**
     * @param  list<string>  $ids
     * @return array<string, array<string, mixed>>
     */
    private function media(Organization $organization, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $organization->media()->with('file')->whereIn('public_id', array_values(array_unique($ids)))->get()
            ->mapWithKeys(static fn (OrganizationMedia $m): array => [$m->public_id => $m->toImage()])->all();
    }
}
