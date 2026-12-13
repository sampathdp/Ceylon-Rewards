<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\WebsiteProvisioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Gives every non-platform organization whatever website parts it is missing (website, branding, default
 * pages, navigation). Idempotent: existing content is never changed. Run once after the organization
 * platform migration (docs/PROGRAMME_TO_ORGANIZATION_MIGRATION_PLAN.md §2).
 */
final class ProvisionOrganizationWebsites extends Command
{
    protected $signature = 'organizations:provision-websites';

    protected $description = 'Create missing website records, default pages and navigation for organizations';

    public function handle(WebsiteProvisioner $provisioner): int
    {
        $total = ['website' => 0, 'branding' => 0, 'pages' => 0, 'navigation' => 0];
        Organization::query()->where('is_platform', false)->orderBy('id')->each(function (Organization $organization) use ($provisioner, &$total): void {
            $created = DB::transaction(static fn (): array => $provisioner->ensure($organization));
            foreach ($created as $key => $value) {
                $total[$key] += (int) $value;
            }
            if (array_filter($created) !== []) {
                $this->line(sprintf('%s: %d page(s), %d menu item(s)%s', $organization->slug, $created['pages'], $created['navigation'],
                    $created['website'] ? ', website created' : ''));
            }
        });
        $this->info(sprintf('Done: %d website(s), %d branding record(s), %d page(s), %d menu item(s) created.',
            $total['website'], $total['branding'], $total['pages'], $total['navigation']));

        return self::SUCCESS;
    }
}
