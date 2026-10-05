<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Communication\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Every limiter answers 429 problem+json with Retry-After once its budget is spent. */
class RateLimitingTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function assertThrottled(TestResponse $response): void
    {
        $response->assertStatus(429)
            ->assertJsonPath('code', 'rate_limited')
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Retry-After');
    }

    public function test_login_is_limited_per_account_and_ip(): void
    {
        $customer = $this->customer('victim@example.test');

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => 'guess number '.$i])->assertUnauthorized();
        }

        // The 6th attempt is refused even with the RIGHT password: brute force gets nothing.
        $this->assertThrottled($this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD]));
    }

    public function test_the_account_limit_ignores_email_case_so_it_cannot_be_dodged(): void
    {
        $customer = $this->customer('case@example.test');

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => $i % 2 ? 'CASE@example.test' : 'case@EXAMPLE.test', 'password' => 'guess '.$i])->assertUnauthorized();
        }
        $this->assertThrottled($this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD]));
    }

    public function test_spraying_many_accounts_from_one_ip_is_limited_too(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->postJson('/api/v1/auth/login', ['email' => "user{$i}@example.test", 'password' => 'whatever password'])->assertUnauthorized();
        }

        $this->assertThrottled($this->postJson('/api/v1/auth/login', ['email' => 'user21@example.test', 'password' => 'whatever password']));
    }

    public function test_limits_are_per_client_ip(): void
    {
        $customer = $this->customer('shared@example.test');

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
                ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => 'guess '.$i])->assertUnauthorized();
        }
        $this->assertThrottled($this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD]));

        // A different client is unaffected.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD])->assertOk();
    }

    public function test_registration_is_limited_per_ip(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/auth/register', $this->registrationPayload(['email' => "bulk{$i}@example.test"]))->assertStatus(202);
        }

        $this->assertThrottled($this->postJson('/api/v1/auth/register', $this->registrationPayload(['email' => 'bulk6@example.test'])));
        $this->assertDatabaseMissing('users', ['email' => 'bulk6@example.test']);
    }

    public function test_forgot_password_is_limited_per_email_and_ip(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/v1/auth/forgot-password', ['email' => 'anyone@example.test'])->assertStatus(202);
        }

        $this->assertThrottled($this->postJson('/api/v1/auth/forgot-password', ['email' => 'anyone@example.test']));
    }

    public function test_reset_password_shares_the_password_limiter(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->postJson('/api/v1/auth/reset-password', ['email' => 'x@example.test', 'token' => 'guess'.$i, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])->assertStatus(422);
        }

        $this->assertThrottled($this->postJson('/api/v1/auth/reset-password', ['email' => 'x@example.test', 'token' => 'guess4', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD]));
    }

    public function test_verification_email_resend_is_limited(): void
    {
        $user = $this->customer('slow@example.test', verified: false);
        $this->actingAsCustomer($user);

        for ($i = 1; $i <= 6; $i++) {
            $this->postJson('/api/v1/auth/email/verification-notification')->assertStatus(202);
        }

        $this->assertThrottled($this->postJson('/api/v1/auth/email/verification-notification'));
    }

    public function test_the_verification_link_endpoint_is_limited(): void
    {
        for ($i = 1; $i <= 6; $i++) {
            $this->getJson('/api/v1/auth/email/verify/'.str_repeat('A', 26).'/'.str_repeat('a', 40).'?signature=bad')->assertStatus(404);
        }

        $this->assertThrottled($this->getJson('/api/v1/auth/email/verify/'.str_repeat('A', 26).'/'.str_repeat('a', 40).'?signature=bad'));
    }

    public function test_the_contact_form_is_limited(): void
    {
        $payload = ['name' => 'Visitor', 'email' => 'visitor@example.test', 'message' => 'Hello, I would like to know more.'];

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/public/contact', $payload)->assertStatus(202);
        }

        $this->assertThrottled($this->postJson('/api/v1/public/contact', $payload));
        $this->assertSame(5, ContactMessage::query()->count());
    }

    public function test_sensitive_actions_have_their_own_stricter_limiter(): void
    {
        config(['security.rate_limits.sensitive.per_user_per_minute' => 3]);
        $customer = $this->customer('busy@example.test');
        $this->actingAsCustomer($customer);

        foreach (['Alpha', 'Beta', 'Gamma'] as $name) {
            $this->patchJson('/api/v1/me', ['first_name' => $name])->assertOk();
        }

        $this->assertThrottled($this->patchJson('/api/v1/me', ['first_name' => 'Delta']));
        $this->getJson('/api/v1/me')->assertOk(); // reads are not affected by the write limiter
    }

    public function test_admin_endpoints_are_limited_per_admin(): void
    {
        config(['security.rate_limits.admin.per_user_per_minute' => 3]);
        $this->actingAsAdmin($this->admin('super_admin'));

        for ($i = 1; $i <= 3; $i++) {
            $this->getJson('/api/v1/admin/users')->assertOk();
        }

        $this->assertThrottled($this->getJson('/api/v1/admin/users'));
    }

    public function test_the_global_api_limit_applies_to_everything(): void
    {
        config(['api.rate_limits.global_per_minute' => 3]);

        for ($i = 1; $i <= 3; $i++) {
            $this->getJson('/api/v1/health')->assertOk();
        }

        $this->assertThrottled($this->getJson('/api/v1/health'));
    }

    public function test_limiter_budgets_come_from_configuration_and_auth_is_stricter_than_the_default(): void
    {
        $limits = config('security.rate_limits');

        $this->assertLessThan(config('api.rate_limits.global_per_minute'), $limits['login']['per_ip_per_minute']);
        $this->assertLessThanOrEqual($limits['login']['per_email_ip_per_minute'], 5);
        $this->assertLessThan($limits['login']['per_email_ip_per_minute'], $limits['admin_login']['per_email_ip_per_minute']);
        $this->assertLessThan($limits['login']['per_ip_per_minute'], $limits['admin_login']['per_ip_per_minute']);
    }
}
