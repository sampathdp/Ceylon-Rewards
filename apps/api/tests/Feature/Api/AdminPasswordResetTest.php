<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** An admin with `users.manage` can set a colleague's password, but never escalate or touch their own. */
class AdminPasswordResetTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private const NEW_PASSWORD = 'a brand new long passphrase 42';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function reset(User $target, string $password = self::NEW_PASSWORD): TestResponse
    {
        return $this->putJson("/api/v1/admin/users/{$target->public_id}/password", ['password' => $password, 'password_confirmation' => $password]);
    }

    public function test_a_super_admin_can_reset_another_admins_password_and_it_is_audited_without_the_secret(): void
    {
        $target = $this->admin('content_manager');
        $this->actingAsAdmin($this->admin('super_admin'));

        $this->reset($target)->assertNoContent();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $target->fresh()->password));
        $log = AuditLog::query()->where('action', 'admin_user.password_reset')->firstOrFail();
        $this->assertStringNotContainsString(self::NEW_PASSWORD, json_encode($log->getAttributes(), JSON_THROW_ON_ERROR));
    }

    public function test_an_admin_cannot_reset_a_super_admin(): void
    {
        $super = $this->admin('super_admin');
        $this->actingAsAdmin($this->admin('admin'));

        $this->reset($super)->assertForbidden();
        $this->assertFalse(Hash::check(self::NEW_PASSWORD, $super->fresh()->password));
    }

    public function test_nobody_resets_their_own_password_here(): void
    {
        $me = $this->admin('super_admin');
        $this->actingAsAdmin($me);

        $this->reset($me)->assertForbidden();
    }

    public function test_a_role_without_users_manage_is_refused(): void
    {
        $target = $this->admin('content_manager');
        $this->actingAsAdmin($this->admin('content_manager'));

        $this->reset($target)->assertForbidden();
    }

    public function test_the_password_policy_applies(): void
    {
        $target = $this->admin('content_manager');
        $this->actingAsAdmin($this->admin('super_admin'));

        $this->reset($target, 'short')->assertUnprocessable();
    }
}
