<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Geography\Models\District;
use App\Modules\Geography\Models\Province;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<District> */
class DistrictFactory extends Factory
{
    protected $model = District::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return [
            'province_id' => Province::factory(),
            'name' => 'Demo District '.$n,
            'slug' => 'demo-district-'.$n,
        ];
    }
}
