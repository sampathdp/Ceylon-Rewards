<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerCategory> */
class PartnerCategoryFactory extends Factory
{
    protected $model = PartnerCategory::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'slug' => 'demo-category-'.$n,
            'name' => 'Demo Category '.$n,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
