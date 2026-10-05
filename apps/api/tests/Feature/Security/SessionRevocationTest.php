<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Sessions die when they should: logout, password change, password reset. */
class SessionRevocationTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private const NEW_PASSWORD = 'a brand new passphrase 42';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        config(['security.rate_limits.sensitive.per_user_per_minute' => 1000]);
    }

    public function test_changing_the_password_signs_out_every_other_session_but_keeps_the_current_one(): void
    {
        $user = $this->customer('multi@example.test');
        $laptop = $this->signIn('customer', $user->email);
        $phone = $this->signIn('customer', $user->email);

        $this->browser($laptop)->getJson('/api/v1/me')->assertOk();
        $this->browser($phone)->getJson('/api/v1/me')->assertOk();

        $this->browser($laptop)->putJson('/api/v1/me/password', [
            'current_password' => self::PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertNoContent();

        $this->browser($phone)->getJson('/api/v1/me')->assertUnauthorized();   // the other device is out
        $this->browser($laptop)->getJson('/api/v1/me')->assertOk();            // the one that changed it stays in
    }

    public function test_resetting_a_forgotten_password_signs_out_existing_sessions(): void
    {
        $user = $this->customer('forgot@example.test');
        $stolen = $this->signIn('customer', $user->email); // e.g. an attacker already has a session

        $token = Password::broker('customers')->createToken($user);
        $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD])
            ->assertNoContent();

        $this->browser($stolen)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_admin_password_change_signs_out_other_admin_sessions(): void
    {
        $admin = $this->admin('admin');
        $office = $this->signIn('admin', $admin->email);
        $elsewhere = $this->signIn('admin', $admin->email);

        $this->browser($office)->putJson('/api/v1/admin/auth/password', [
            'current_password' => self::PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertNoContent();

        $this->browser($elsewhere)->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
        $this->browser($office)->getJson('/api/v1/admin/auth/me')->assertOk();
    }

    public function test_a_session_cookie_is_useless_after_logout_even_if_replayed(): void
    {
        $user = $this->customer('replay@example.test');
        $cookies = $this->signIn('customer', $user->email);

        $this->browser($cookies)->postJson('/api/v1/auth/logout')->assertNoContent();

        // Replaying the captured cookie (what a thief with a copy would do) gets nothing.
        $this->browser($cookies)->getJson('/api/v1/me')->assertUnauthorized();
        $this->browser($cookies)->patchJson('/api/v1/me', ['first_name' => 'Thief'])->assertUnauthorized();
    }

    public function test_signing_in_again_does_not_revive_an_old_session(): void
    {
        $user = $this->customer('again@example.test');
        $first = $this->signIn('customer', $user->email);
        $this->browser($first)->postJson('/api/v1/auth/logout')->assertNoContent();

        $second = $this->signIn('customer', $user->email);

        $this->assertNotSame($first['cr_session'], $second['cr_session']);
        $this->browser($first)->getJson('/api/v1/me')->assertUnauthorized();
        $this->browser($second)->getJson('/api/v1/me')->assertOk();
    }

    public function test_the_password_change_requires_the_current_password_so_a_hijacked_session_cannot_lock_the_owner_out(): void
    {
        $user = $this->customer('hijack@example.test');
        $cookies = $this->signIn('customer', $user->email);

        $this->browser($cookies)->putJson('/api/v1/me/password', [
            'current_password' => 'attacker does not know it', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertOk();
    }
}
