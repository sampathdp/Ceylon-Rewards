<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Access\Services\Totp;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Admin sessions, and the hard separation between the customer and admin surfaces. */
class AdminSessionSecurityTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_admin_login_uses_its_own_cookie_and_returns_abilities(): void
    {
        $admin = $this->admin('content_manager');

        $response = $this->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => self::PASSWORD])
            ->assertStatus(202)
            ->assertJsonPath('data.mfa_state', 'challenge')
            ->assertJsonMissingPath('data.abilities');

        $names = collect($response->headers->getCookies())->map->getName()->all();
        $this->assertContains('cr_admin_session', $names);
        $this->assertNotContains('cr_session', $names, 'the customer cookie is never issued by the admin surface');

        $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === 'cr_admin_session');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        // Idle lifetime is 30 minutes for admins (customers get 120).
        $this->assertEqualsWithDelta(now()->addMinutes(30)->timestamp, $cookie->getExpiresTime(), 5);
        $pending = $this->cookiesFrom($response);
        $this->browser($pending)->getJson('/api/v1/admin/auth/me')->assertForbidden();
        $verified = $this->browser($pending)->postJson('/api/v1/admin/auth/mfa/verify', [
            'code' => Totp::at(self::MFA_SECRET, intdiv(now()->timestamp, 30)),
        ])->assertOk();
        $this->browser($this->cookiesFrom($verified) + $pending)->getJson('/api/v1/admin/auth/me')
            ->assertOk()->assertJsonPath('data.id', $admin->public_id)
            ->assertJsonFragment(['abilities' => $admin->abilities()]);
    }

    public function test_customer_cookie_lifetime_is_longer_than_the_admin_one(): void
    {
        $customer = $this->customer('c@example.test');

        $cookie = collect($this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD])->headers->getCookies())
            ->first(fn ($c) => $c->getName() === 'cr_session');

        $this->assertEqualsWithDelta(now()->addMinutes(120)->timestamp, $cookie->getExpiresTime(), 5);
    }

    public function test_customer_credentials_do_not_work_on_the_admin_endpoint_and_vice_versa(): void
    {
        $customer = $this->customer('cust@example.test');
        $admin = $this->admin('super_admin');

        $this->postJson('/api/v1/admin/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD])
            ->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
        $this->postJson('/api/v1/auth/login', ['email' => $admin->email, 'password' => self::PASSWORD])
            ->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
    }

    public function test_a_session_on_one_surface_grants_nothing_on_the_other(): void
    {
        $customer = $this->customer('cust2@example.test');
        $admin = $this->admin('super_admin');

        $customerCookies = $this->signIn('customer', $customer->email);
        $adminCookies = $this->signIn('admin', $admin->email);

        // Even a browser holding BOTH cookies is treated per surface.
        $both = $customerCookies + $adminCookies;
        $this->browser($both)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $customer->public_id);
        $this->browser($both)->getJson('/api/v1/admin/auth/me')->assertOk()->assertJsonPath('data.id', $admin->public_id);

        // Only a customer cookie: the admin API says 401. Only an admin cookie: the customer API says 401.
        $this->browser($customerCookies)->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
        $this->browser($customerCookies)->getJson('/api/v1/admin/customers')->assertUnauthorized();
        $this->browser($adminCookies)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_customer_forced_onto_the_admin_guard_still_has_no_abilities(): void
    {
        // Defence in depth: even if a customer user object somehow reached the admin guard,
        // every ability check fails because abilities exist only for active admins.
        $customer = $this->customer('forced@example.test');

        $this->actingAsAdmin($customer)->getJson('/api/v1/admin/customers')->assertForbidden();
        $this->actingAsAdmin($customer)->getJson('/api/v1/admin/audit-logs')->assertForbidden();
        $this->actingAsAdmin($customer)->getJson('/api/v1/admin/users')->assertForbidden();
        $this->assertSame([], $customer->abilities());
    }

    public function test_the_guards_resolve_only_their_own_account_type(): void
    {
        $customer = $this->customer('g1@example.test');
        $admin = $this->admin('admin');

        $customers = auth()->createUserProvider('customers');
        $admins = auth()->createUserProvider('admins');

        $this->assertNotNull($customers->retrieveById($customer->id));
        $this->assertNull($customers->retrieveById($admin->id));
        $this->assertNotNull($admins->retrieveById($admin->id));
        $this->assertNull($admins->retrieveById($customer->id));
        $this->assertNull($admins->retrieveByCredentials(['email' => $customer->email]));
    }

    public function test_inactive_accounts_and_accounts_without_a_profile_cannot_authenticate(): void
    {
        $suspended = $this->admin('admin');
        $suspended->forceFill(['status' => UserStatus::Suspended])->save();
        // An admin-type user that has no admin_profiles row.
        $headless = User::factory()->create(['type' => 'admin', 'password' => Hash::make(self::PASSWORD)]);

        $this->postJson('/api/v1/admin/auth/login', ['email' => $suspended->email, 'password' => self::PASSWORD])->assertUnauthorized();
        $this->postJson('/api/v1/admin/auth/login', ['email' => $headless->email, 'password' => self::PASSWORD])->assertUnauthorized();
        $this->assertSame([], $suspended->abilities(), 'a suspended admin holds no abilities even with roles attached');
    }

    public function test_admin_sessions_never_use_remember_me(): void
    {
        $admin = $this->admin('admin');

        $response = $this->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => self::PASSWORD, 'remember' => true])->assertStatus(202);

        $names = collect($response->headers->getCookies())->map->getName()->implode(',');
        $this->assertStringNotContainsString('remember_', $names);
        $this->assertNull($admin->fresh()->remember_token);
    }

    public function test_admin_session_has_an_absolute_lifetime(): void
    {
        $admin = $this->admin('admin');
        $cookies = $this->signIn('admin', $admin->email);

        // An admin who stays active (a request every 25 minutes, inside the 30 minute idle limit)...
        for ($minutes = 25; $minutes <= 700; $minutes += 25) {
            $this->travelTo(now()->addMinutes(25));
            $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertOk();
        }

        // ...is still signed out once 12 hours have passed since login, however active they were.
        $this->travelTo(now()->addMinutes(25));
        $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
        $this->travelBack();
    }

    public function test_admin_session_expires_after_30_idle_minutes(): void
    {
        // The test's session store is built once; give it the admin idle lifetime up front
        // (in production every request builds it fresh, after SurfaceSession has chosen the lifetime).
        config(['session.lifetime' => config('security.sessions.admin.idle_minutes')]);
        $admin = $this->admin('admin');
        $cookies = $this->signIn('admin', $admin->email);

        $this->travel(29)->minutes();
        $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertOk();

        $this->travel(31)->minutes();
        $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
        $this->travelBack();
    }

    public function test_admin_login_is_throttled_harder_than_customer_login(): void
    {
        $admin = $this->admin('admin');

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => 'wrong password '.$i])->assertUnauthorized();
        }
        $this->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => self::PASSWORD])
            ->assertStatus(429)->assertJsonPath('code', 'rate_limited')->assertHeader('Retry-After');
    }

    public function test_admin_logout_and_password_change(): void
    {
        $admin = $this->admin('admin');
        $cookies = $this->signIn('admin', $admin->email);
        $new = 'a brand new passphrase 42';

        $this->browser($cookies)->putJson('/api/v1/admin/auth/password', [
            'current_password' => 'not my password', 'password' => $new, 'password_confirmation' => $new,
        ])->assertStatus(422)->assertJsonValidationErrorFor('current_password', 'errors');

        $this->browser($cookies)->putJson('/api/v1/admin/auth/password', [
            'current_password' => self::PASSWORD, 'password' => $new, 'password_confirmation' => $new,
        ])->assertNoContent();

        $this->browser($cookies)->postJson('/api/v1/admin/auth/logout')->assertNoContent();
        $this->browser($cookies)->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
        $this->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => $new])->assertStatus(202);
    }
}
