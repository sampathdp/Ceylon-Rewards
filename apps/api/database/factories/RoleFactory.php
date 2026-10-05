<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Access\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Role> */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 99999);

        return ['name' => 'demo_role_'.$n, 'label' => 'Demo role '.$n, 'is_system' => false];
    }
}
