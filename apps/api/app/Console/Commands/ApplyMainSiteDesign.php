<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\SiteCache;
use App\Modules\Organizations\Services\WebsiteProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Gives existing organization websites the main-site design: the Home, Partners, Offers, Membership and
 * How it works pages are replaced with the current default content (main-site section blocks with the
 * Ceylon Rewards copy), which administrators then edit in the page editor. Overwrites what editors wrote
 * on those pages, so it asks first. Without --publish the new content waits as a draft to be published.
 */
final class ApplyMainSiteDesign extends Command
{
    protected $signature = 'organizations:apply-main-site-design
        {organization?* : Organization slugs (default: every organization)}
        {--publish : Put the new content live at once on pages that are already published}
        {--force : Do not ask for confirmation}';

    protected $description = 'Replace the main pages of organization websites with the main-site design';

    public function handle(WebsiteProvisioner $provisioner, SiteCache $cache): int
    {
        $slugs = (array) $this->argument('organization');
        $query = Organization::query()->where('is_platform', false)->orderBy('id');
        if ($slugs !== []) {
            $query->whereIn('slug', $slugs);
        }
        $count = (clone $query)->count();
        if ($count === 0) {
            $this->warn('No matching organization.');

            return self::FAILURE;
        }
        $pages = implode(', ', WebsiteProvisioner::MAIN_SITE_PAGES);
        if (! $this->option('force') && ! $this->confirm("Replace the {$pages} pages of {$count} organization website(s)? Edits on those pages are lost.")) {
            return self::FAILURE;
        }

        $query->each(function (Organization $organization) use ($provisioner, $cache): void {
            $changed = DB::transaction(fn (): array => $provisioner->applyMainSiteDesign($organization, (bool) $this->option('publish')));
            if ($changed !== []) {
                $cache->bump($organization);
            }
            $this->line(sprintf('%s: %s', $organization->slug, $changed === [] ? 'no pages changed' : implode(', ', $changed)));
        });

        return self::SUCCESS;
    }
}
