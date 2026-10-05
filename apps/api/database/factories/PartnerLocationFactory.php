<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Geography\Models\District;
use App\Modules\Partners\Enums\LocationStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerLocation> */
class PartnerLocationFactory extends Factory
{
    protected $model = PartnerLocation::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'name' => 'Demo branch',
            'address_line' => fake()->streetAddress(),
            'city' => fake()->city(),
            'district_id' => District::factory(),
            'latitude' => fake()->randomFloat(6, 5.9, 9.8),
            'longitude' => fake()->randomFloat(6, 79.6, 81.8),
            'phone' => '+9411'.fake()->numerify('#######'),
            'status' => LocationStatus::Active,
            'is_primary' => false,
        ];
    }

    public function primary(): static
    {
        return $this->state(['is_primary' => true]);
    }
}
