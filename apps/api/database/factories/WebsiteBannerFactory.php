<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Content\Models\WebsiteBanner;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<WebsiteBanner> */
class WebsiteBannerFactory extends Factory
{
    protected $model = WebsiteBanner::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'placement' => 'home_hero',
            'title' => 'Demo banner '.fake()->unique()->numberBetween(1, 99999),
            'subtitle' => fake()->sentence(6),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addWeek(),
            'status' => LifecycleStatus::Active,
            'sort_order' => 0,
        ];
    }

    public function lapsed(): static
    {
        return $this->state(['starts_at' => now()->subMonth(), 'ends_at' => now()->subHour()]);
    }
}
