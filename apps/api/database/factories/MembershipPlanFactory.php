<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MembershipPlan> */
class MembershipPlanFactory extends Factory
{
    protected $model = MembershipPlan::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'code' => 'demo-plan-'.$n,
            'name' => 'Demo Plan '.$n,
            'description' => 'Fictional demonstration plan.',
            'duration_months' => 12,
            'price_minor' => 1_500_000, // LKR 15,000.00
            'currency' => 'LKR',
            'is_active' => true,
            'sort_order' => 0,
            // Plans belong to an organization; the default is the general Ceylon Rewards scheme.
            'organization_id' => static fn (): int => Organization::platformId(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
