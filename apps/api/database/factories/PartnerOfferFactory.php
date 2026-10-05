<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Models\Partner;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerOffer> */
class PartnerOfferFactory extends Factory
{
    protected $model = PartnerOffer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'title' => 'Demo offer '.fake()->unique()->numberBetween(1, 99999),
            'summary' => fake()->sentence(8),
            'description' => 'Fictional demonstration offer. '.fake()->paragraph(),
            'cta_label' => 'View offer',
            'cta_url' => 'https://example.test/offer',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addMonth(),
            'status' => LifecycleStatus::Active,
            'is_featured' => false,
            'display_order' => 0,
        ];
    }

    /** Still marked active although its window closed: what the expiry job exists to fix. */
    public function lapsed(): static
    {
        return $this->state(['starts_at' => now()->subMonth(), 'ends_at' => now()->subHour()]);
    }

    public function draft(): static
    {
        return $this->state(['status' => LifecycleStatus::Draft]);
    }
}
