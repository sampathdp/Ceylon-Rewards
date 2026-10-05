<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\AdminProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AdminProfile> */
class AdminProfileFactory extends Factory
{
    protected $model = AdminProfile::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['type' => UserType::Admin]),
            'user_type' => 'admin',
            'display_name' => fake()->name(),
            'job_title' => fake()->jobTitle(),
        ];
    }
}
