<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Geography\Models\Province;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Province> */
class ProvinceFactory extends Factory
{
    protected $model = Province::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => 'Demo Province '.fake()->unique()->numberBetween(1, 99999)];
    }
}
