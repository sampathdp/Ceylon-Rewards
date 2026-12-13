<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Access\Services\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class AdminMfaTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_unenrolled_admin_cannot_reach_privileged_routes_until_totp_is_confirmed(): void
    {
        $admin = $this->admin('super_admin');
        $admin->adminProfile->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null])->save();
        $login = $this->postJson('/api/v1/admin/auth/login', [
            'email' => $admin->email, 'password' => self::PASSWORD,
        ])->assertStatus(202)->assertJsonPath('data.mfa_state', 'enroll');
        $cookies = $this->cookiesFrom($login);

        $this->browser($cookies)->getJson('/api/v1/admin/customers')->assertForbidden();
        $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertForbidden();
        $enroll = $this->browser($cookies)->postJson('/api/v1/admin/auth/mfa/enroll')->assertOk();
        $secret = $enroll->json('data.secret');
        $this->assertStringStartsWith('otpauth://totp/', $enroll->json('data.provisioning_uri'));
        $this->browser($cookies)->postJson('/api/v1/admin/auth/mfa/confirm', ['code' => '000000'])->assertUnauthorized();
        $this->browser($cookies)->getJson('/api/v1/admin/customers')->assertForbidden();

        $confirmed = $this->browser($cookies)->postJson('/api/v1/admin/auth/mfa/confirm', [
            'code' => Totp::at($secret, intdiv(now()->timestamp, 30)),
        ])->assertOk();
        $codes = $confirmed->json('data.recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertStringNotContainsString($codes[0], (string) $admin->adminProfile()->first()->getRawOriginal('mfa_recovery_codes'));
        $verifiedCookies = $this->cookiesFrom($confirmed) + $cookies;
        $this->browser($verifiedCookies)->getJson('/api/v1/admin/customers')->assertOk();
    }

    public function test_recovery_code_can_be_used_once_and_mfa_reset_requires_verified_manager(): void
    {
        $target = $this->admin('admin');
        $manager = $this->admin('super_admin');
        $target->adminProfile->forceFill(['mfa_secret' => null, 'mfa_confirmed_at' => null])->save();
        $login = $this->postJson('/api/v1/admin/auth/login', ['email' => $target->email, 'password' => self::PASSWORD])->assertStatus(202);
        $cookies = $this->cookiesFrom($login);
        $secret = $this->browser($cookies)->postJson('/api/v1/admin/auth/mfa/enroll')->json('data.secret');
        $confirmed = $this->browser($cookies)->postJson('/api/v1/admin/auth/mfa/confirm', [
            'code' => Totp::at($secret, intdiv(now()->timestamp, 30)),
        ])->assertOk();
        $code = $confirmed->json('data.recovery_codes.0');

        $fresh = $this->postJson('/api/v1/admin/auth/login', ['email' => $target->email, 'password' => self::PASSWORD])->assertStatus(202);
        $pending = $this->cookiesFrom($fresh);
        $recovered = $this->browser($pending)->postJson('/api/v1/admin/auth/mfa/recover', ['code' => $code])->assertOk();
        $this->browser($this->cookiesFrom($recovered) + $pending)->getJson('/api/v1/admin/auth/me')->assertOk();
        $another = $this->postJson('/api/v1/admin/auth/login', ['email' => $target->email, 'password' => self::PASSWORD])->assertStatus(202);
        $this->browser($this->cookiesFrom($another))->postJson('/api/v1/admin/auth/mfa/recover', ['code' => $code])->assertUnauthorized();

        $managerCookies = $this->signIn('admin', $manager->email);
        $this->browser($managerCookies)->deleteJson('/api/v1/admin/users/'.$target->public_id.'/mfa', [
            'current_password' => 'wrong',
        ])->assertForbidden();
        $this->browser($managerCookies)->deleteJson('/api/v1/admin/users/'.$target->public_id.'/mfa', [
            'current_password' => self::PASSWORD,
        ])->assertNoContent();
        $this->assertNull($target->adminProfile()->first()->mfa_confirmed_at);
    }
}
