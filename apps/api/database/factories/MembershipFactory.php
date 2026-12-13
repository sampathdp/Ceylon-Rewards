<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Support\MembershipNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Membership> */
class MembershipFactory extends Factory
{
    protected $model = Membership::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'membership_number' => MembershipNumber::generate(),
            'customer_id' => CustomerProfile::factory(),
            'membership_plan_id' => MembershipPlan::factory(),
            // Always the plan's organization, as CreateMembership records it.
            'organization_id' => static fn (array $attributes): int => (int) MembershipPlan::query()->whereKey($attributes['membership_plan_id'])->value('organization_id'),
            'status' => MembershipStatus::Active,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonths(12),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => MembershipStatus::Pending]);
    }

    public function suspended(): static
    {
        return $this->state(['status' => MembershipStatus::Suspended]);
    }

    public function expired(): static
    {
        return $this->state([
            'status' => MembershipStatus::Expired,
            'starts_at' => now()->subMonths(13),
            'expires_at' => now()->subMonth(),
        ]);
    }

    /** Status still says active although the term ended: what the expiry job exists to fix. */
    public function lapsed(): static
    {
        return $this->state([
            'status' => MembershipStatus::Active,
            'starts_at' => now()->subMonths(13),
            'expires_at' => now()->subHour(),
        ]);
    }
}
