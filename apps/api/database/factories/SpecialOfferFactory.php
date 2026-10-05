<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Offers\Models\SpecialOffer;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SpecialOffer> */
class SpecialOfferFactory extends Factory
{
    protected $model = SpecialOffer::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'slug' => 'demo-campaign-'.$n,
            'title' => 'Demo campaign '.$n,
            'summary' => fake()->sentence(8),
            'description' => 'Fictional demonstration campaign.',
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeeks(2),
            'status' => LifecycleStatus::Active,
            'is_featured' => false,
            'display_order' => 0,
        ];
    }
}
