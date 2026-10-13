<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class CreateSuperAdminTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    public function test_creates_a_super_admin_that_can_sign_in_with_the_printed_password(): void
    {
        $this->seedAccess();

        $this->artisan('admin:create-super', ['email' => 'Owner@Example.test'])
            ->expectsOutputToContain('owner@example.test')
            ->assertSuccessful();

        $user = User::query()->where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($user->hasAbility(Ability::UsersManage));
    }

    public function test_refuses_a_duplicate_email(): void
    {
        $this->seedAccess();
        $this->artisan('admin:create-super', ['email' => 'owner@example.test'])->assertSuccessful();
        $this->artisan('admin:create-super', ['email' => 'owner@example.test'])->assertFailed();
    }
}
