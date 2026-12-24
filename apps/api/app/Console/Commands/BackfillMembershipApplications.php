<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Corporate\Models\MembershipApplication;
use App\Modules\Corporate\Services\ApplicationWorkflow;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Puts customers who registered before registration opened an application into the approval queue.
 * Only active customers who never had an application or a membership, so it is safe to run again.
 */
final class BackfillMembershipApplications extends Command
{
    protected $signature = 'applications:backfill
        {--dry-run : Only count the customers that would be added}';

    protected $description = 'Add existing customers without an application or membership to the approval queue';

    public function handle(ApplicationWorkflow $applications): int
    {
        $query = User::query()->customers()->with('customerProfile')
            ->where('status', UserStatus::Active->value)
            ->has('customerProfile')
            ->whereNotIn('id', MembershipApplication::query()->select('customer_id'))
            ->whereNotIn('id', Membership::query()->select('customer_id'));

        if ($this->option('dry-run')) {
            $this->info("{$query->count()} customer(s) would be added.");

            return self::SUCCESS;
        }

        $platformId = Organization::platformId();
        $organizations = Organization::query()->with('settings')->get()->keyBy('id');
        $added = 0;
        $query->chunkById(100, function ($customers) use ($applications, $organizations, $platformId, &$added): void {
            foreach ($customers as $customer) {
                $organization = $organizations[$customer->customerProfile->organization_id ?? $platformId];
                DB::transaction(fn () => $applications->openOnRegistration($customer, $organization));
                $added++;
            }
        });
        $this->info("{$added} customer(s) added.");

        return self::SUCCESS;
    }
}
