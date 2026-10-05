<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Demo partners are numbered ("Demo Partner 42") so they can never be mistaken
 * for a real Ceylon Rewards partner.
 *
 * @extends Factory<Partner>
 */
class PartnerFactory extends Factory
{
    protected $model = Partner::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'slug' => 'demo-partner-'.$n,
            'business_name' => 'Demo Partner '.$n,
            'legal_name' => 'Demo Partner '.$n.' (Pvt) Ltd',
            'description' => 'Fictional demonstration partner. '.fake()->sentence(12),
            'status' => PartnerStatus::Draft,
            'is_featured' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(['status' => PartnerStatus::Active, 'published_at' => now()->subWeek()]);
    }

    public function featured(): static
    {
        return $this->state(['is_featured' => true]);
    }
}
