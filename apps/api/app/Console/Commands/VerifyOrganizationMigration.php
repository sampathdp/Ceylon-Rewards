<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Proves the programme → organization migration is complete and consistent. Read-only. Exits non-zero
 * and lists the offending ids when anything is unmigrated or disagrees with the programme map.
 */
final class VerifyOrganizationMigration extends Command
{
    protected $signature = 'organizations:verify-migration';

    protected $description = 'Report records that are not (or not consistently) migrated to organizations';

    public function handle(): int
    {
        $checks = [
            'programmes without an organization' => DB::table('membership_programmes')->whereNull('organization_id')->pluck('id'),
            'platform organizations (must be exactly one)' => ($n = DB::table('organizations')->where('is_platform', true)->count()) === 1 ? collect() : collect([$n]),
        ];

        foreach (['membership_plans', 'memberships', 'membership_applications', 'organization_user_assignments',
            'organization_partner_assignments', 'organization_offer_assignments', 'organization_employee_records',
            'organization_employee_imports'] as $table) {
            $checks["{$table} without organization"] = DB::table($table)->whereNull('organization_id')->pluck('id');
            $checks["{$table} disagreeing with the programme map"] = DB::table("{$table} as t")
                ->join('membership_programmes as p', 'p.id', '=', 't.membership_programme_id')
                ->whereColumn('p.organization_id', '!=', 't.organization_id')->pluck('t.id');
        }
        $checks['customers disagreeing with the programme map'] = DB::table('customer_profiles as c')
            ->join('membership_programmes as p', 'p.id', '=', 'c.membership_programme_id')
            ->where(static fn ($q) => $q->whereNull('c.organization_id')->orWhereColumn('p.organization_id', '!=', 'c.organization_id'))
            ->pluck('c.user_id');
        $checks['memberships whose organization differs from their plan'] = DB::table('memberships as m')
            ->join('membership_plans as p', 'p.id', '=', 'm.membership_plan_id')
            ->whereColumn('m.organization_id', '!=', 'p.organization_id')->pluck('m.id');
        $checks['organizations without membership settings'] = DB::table('organizations')
            ->whereNotIn('id', DB::table('organization_membership_settings')->select('organization_id'))->pluck('id');
        foreach (['organization_websites' => 'website', 'organization_branding' => 'branding'] as $table => $label) {
            $checks["organizations without {$label}"] = DB::table('organizations')->where('is_platform', false)
                ->whereNotIn('id', DB::table($table)->select('organization_id'))->pluck('id');
        }
        $checks['organizations without a home page'] = DB::table('organizations')->where('is_platform', false)
            ->whereNotIn('id', DB::table('organization_pages')->where('template', 'home')->select('organization_id'))->pluck('id');

        $failed = 0;
        foreach ($checks as $label => $ids) {
            if ($ids->isNotEmpty()) {
                $failed++;
                $this->error(sprintf('%s: %d (%s)', $label, $ids->count(), $ids->take(20)->implode(', ')));
            }
        }
        if ($failed > 0) {
            $this->line('Run `php artisan organizations:provision-websites` for missing website parts; investigate the rest before release.');

            return self::FAILURE;
        }
        $this->info('OK: every programme, plan, membership, application, assignment, employee record and import is mapped to its organization.');

        return self::SUCCESS;
    }
}
