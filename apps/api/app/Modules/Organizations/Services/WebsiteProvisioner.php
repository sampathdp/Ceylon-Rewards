<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Models\OrganizationWebsite;
use App\Modules\Organizations\Support\DefaultWebsite;

/**
 * Creates whatever an organization website is missing: website record (draft), branding, default pages
 * and navigation. Idempotent and never overwrites existing content, so it serves both organization
 * creation and the post-migration `organizations:provision-websites` command. Call inside a transaction.
 */
final class WebsiteProvisioner
{
    /** @return array{website: bool, branding: bool, pages: int, navigation: int} what was created */
    public function ensure(Organization $organization): array
    {
        if ($organization->is_platform) {
            return ['website' => false, 'branding' => false, 'pages' => 0, 'navigation' => 0];
        }
        $created = ['website' => false, 'branding' => false, 'pages' => 0, 'navigation' => 0];

        if (! $organization->website()->exists()) {
            $website = new OrganizationWebsite(['display_name' => $organization->name, 'contact_email' => $organization->email,
                'contact_phone' => $organization->phone, 'contact_address' => $organization->address]);
            $website->organization()->associate($organization);
            $website->forceFill(['status' => 'draft'])->save();
            $created['website'] = true;
        }
        if (! $organization->branding()->exists()) {
            $organization->branding()->create([]);
            $created['branding'] = true;
        }

        $existing = $organization->pages()->pluck('id', 'slug')->all();
        foreach (DefaultWebsite::pages($organization->name, $organization->slug) as $order => $definition) {
            if (isset($existing[$definition['slug']])) {
                continue;
            }
            $page = new OrganizationPage([
                'slug' => $definition['slug'], 'title' => $definition['title'],
                'blocks' => $definition['blocks'], 'is_visible' => true, 'sort_order' => $order,
            ]);
            $page->organization()->associate($organization);
            $page->forceFill(['template' => $definition['template'], 'status' => 'draft', 'has_unpublished_changes' => true])->save();
            $existing[$definition['slug']] = $page->id;
            $created['pages']++;
        }

        if (! $organization->navigationItems()->exists()) {
            $order = ['header' => 0, 'footer' => 0];
            foreach (DefaultWebsite::navigation() as $item) {
                if (! isset($existing[$item['page']])) {
                    continue;
                }
                $organization->navigationItems()->create([
                    'placement' => $item['placement'], 'label' => $item['label'],
                    'organization_page_id' => $existing[$item['page']], 'is_visible' => true,
                    'sort_order' => $order[$item['placement']]++,
                ]);
                $created['navigation']++;
            }
        }

        return $created;
    }

    /**
     * Replaces the blocks of default pages nobody has touched (never saved by an editor, never published)
     * with the current default content, so existing websites pick up a new default design. Pages an
     * administrator has edited or published are left alone. Call inside a transaction.
     */
    public function refreshUntouchedPages(Organization $organization): int
    {
        if ($organization->is_platform) {
            return 0;
        }
        $refreshed = 0;
        foreach (DefaultWebsite::pages($organization->name, $organization->slug) as $definition) {
            $refreshed += $organization->pages()
                ->where('slug', $definition['slug'])->where('template', $definition['template'])
                ->where('status', 'draft')->whereNull('published_at')->whereNull('published_blocks')
                ->whereNull('updated_by_user_id')->where('lock_version', 1)
                ->update(['blocks' => json_encode($definition['blocks'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now()]);
        }

        return $refreshed;
    }
}
