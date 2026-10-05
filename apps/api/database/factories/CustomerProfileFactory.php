<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerProfile> */
class CustomerProfileFactory extends Factory
{
    protected $model = CustomerProfile::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            // Raw state (not ->customer()) because this factory creates the profile itself.
            'user_id' => User::factory()->state(['type' => UserType::Customer]),
            'user_type' => 'customer',
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-70 years', '-18 years')->format('Y-m-d'),
            'marketing_opt_in' => fake()->boolean(30),
        ];
    }
}
