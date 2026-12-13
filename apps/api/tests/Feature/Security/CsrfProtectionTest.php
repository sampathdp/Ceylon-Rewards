<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * Cookie sessions need CSRF protection. Laravel skips the check under test, so these
 * tests switch it on (config security.csrf_enforced_in_tests) and walk the real
 * browser protocol: fetch the XSRF-TOKEN cookie, echo it in X-XSRF-TOKEN.
 */
class CsrfProtectionTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        config(['security.csrf_enforced_in_tests' => true]);
    }

    /** What first-party JS does: GET the csrf endpoint, keep the cookies, send the token back as a header. @return array{cookies: array<string, string>, header: array<string, string>} */
    private function handshake(string $surface): array
    {
        $this->browser([]);
        $response = $this->getJson($surface === 'admin' ? '/api/v1/admin/auth/csrf' : '/api/v1/auth/csrf')->assertNoContent();
        $cookies = $this->cookiesFrom($response);

        $this->assertArrayHasKey('XSRF-TOKEN', $cookies);

        return ['cookies' => $cookies, 'header' => ['X-XSRF-TOKEN' => $cookies['XSRF-TOKEN']]];
    }

    public function test_state_changing_requests_without_a_token_are_rejected_with_419(): void
    {
        $customer = $this->customer('csrf@example.test');

        $this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD])
            ->assertStatus(419)->assertJsonPath('code', 'csrf_token_mismatch');
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertStatus(419);
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $customer->email])->assertStatus(419);
        $this->postJson('/api/v1/admin/auth/login', ['email' => $customer->email, 'password' => 'x'])->assertStatus(419);

        $this->assertDatabaseCount('authentication_events', 0);
    }

    public function test_the_handshake_makes_the_same_request_succeed(): void
    {
        $customer = $this->customer('csrf2@example.test');
        $h = $this->handshake('customer');

        $this->browser($h['cookies'])
            ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD], $h['header'])
            ->assertOk()->assertJsonPath('data.id', $customer->public_id);
    }

    public function test_a_forged_or_foreign_token_is_rejected(): void
    {
        $customer = $this->customer('csrf3@example.test');
        $h = $this->handshake('customer');
        $other = $this->handshake('customer'); // a different browser's token

        $this->browser($h['cookies'])
            ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD], ['X-XSRF-TOKEN' => 'forged'])
            ->assertStatus(419);

        $this->browser($h['cookies'])
            ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD], $other['header'])
            ->assertStatus(419);
    }

    public function test_a_cross_site_request_with_the_cookie_but_no_token_is_rejected(): void
    {
        $customer = $this->customer('csrf4@example.test');
        $cookies = $this->handshake('customer')['cookies']; // the victim's browser holds the cookies...

        // ...and an attacker's page makes the browser send a POST: cookies ride along, the custom header cannot.
        $this->browser($cookies)
            ->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD], ['Origin' => 'https://evil.example', 'Referer' => 'https://evil.example/'])
            ->assertStatus(419);
    }

    public function test_the_signed_in_state_changing_endpoints_need_the_token_too(): void
    {
        $customer = $this->customer('csrf5@example.test');
        $h = $this->handshake('customer');
        $login = $this->browser($h['cookies'])->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD], $h['header'])->assertOk();
        $cookies = $this->cookiesFrom($login) + $h['cookies'];
        $token = ['X-XSRF-TOKEN' => $cookies['XSRF-TOKEN']];

        $this->browser($cookies)->patchJson('/api/v1/me', ['first_name' => 'Evil'])->assertStatus(419);
        $this->browser($cookies)->postJson('/api/v1/auth/logout')->assertStatus(419);
        $this->assertNotSame('Evil', $customer->fresh()->customerProfile->first_name);

        $this->browser($cookies)->patchJson('/api/v1/me', ['first_name' => 'Good'], $token)->assertOk();
        $this->browser($cookies)->postJson('/api/v1/auth/logout', [], $token)->assertNoContent();
    }

    public function test_reads_never_need_a_token(): void
    {
        $this->getJson('/api/v1/health')->assertOk();
        $this->getJson('/api/v1/me')->assertUnauthorized(); // 401, not 419
        $this->getJson('/api/v1/admin/auth/me')->assertUnauthorized();
    }

    public function test_the_admin_surface_has_its_own_csrf_token(): void
    {
        $admin = $this->admin('admin');
        $customerHandshake = $this->handshake('customer');
        $adminHandshake = $this->handshake('admin');

        // A token from the customer surface does not work on the admin surface (different session).
        $this->browser($adminHandshake['cookies'])
            ->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => self::PASSWORD], $customerHandshake['header'])
            ->assertStatus(419);

        $this->browser($adminHandshake['cookies'])
            ->postJson('/api/v1/admin/auth/login', ['email' => $admin->email, 'password' => self::PASSWORD], $adminHandshake['header'])
            ->assertStatus(202);
    }

    public function test_public_endpoints_without_a_session_are_not_cookie_authenticated_so_need_no_csrf(): void
    {
        // The contact form starts no session and carries no credentials: there is nothing to forge.
        $response = $this->postJson('/api/v1/public/contact', ['name' => 'Visitor', 'email' => 'v@example.test', 'message' => 'A perfectly fine message.'])
            ->assertStatus(202);

        $this->assertSame([], $this->cookiesFrom($response));
    }
}
