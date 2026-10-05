<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\AdminProfile;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Plain `User::factory()` creates a bare login (no profile). Use `->customer()` or
 * `->admin()` to also create the matching profile row in one go.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    private static ?string $password = null;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'type' => UserType::Customer,
            'email' => fake()->unique()->userName().'@example.test',
            'email_verified_at' => now(),
            'phone' => null,
            'password' => self::$password ??= Hash::make('password'),
            'status' => UserStatus::Active,
            'remember_token' => null,
        ];
    }

    public function customer(): static
    {
        return $this->state(['type' => UserType::Customer])
            ->afterCreating(function (User $user): void {
                CustomerProfile::factory()->create(['user_id' => $user->id]);
            });
    }

    public function admin(): static
    {
        return $this->state(['type' => UserType::Admin])
            ->afterCreating(function (User $user): void {
                AdminProfile::factory()->create(['user_id' => $user->id]);
            });
    }

    public function suspended(): static
    {
        return $this->state(['status' => UserStatus::Suspended]);
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }
}
