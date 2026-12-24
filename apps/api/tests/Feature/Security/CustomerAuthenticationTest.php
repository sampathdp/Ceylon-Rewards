<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\AccountAlreadyExists;
use App\Modules\Identity\Notifications\ResetCustomerPassword;
use App\Modules\Identity\Notifications\VerifyCustomerEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class CustomerAuthenticationTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        // These tests exercise many attempts; throttling has its own test class.
        config([
            'security.rate_limits.password.per_email_ip_per_hour' => 1000,
            'security.rate_limits.password.per_ip_per_hour' => 1000,
            'security.rate_limits.login.per_email_ip_per_minute' => 1000,
            'security.rate_limits.login.per_ip_per_minute' => 1000,
            'security.rate_limits.login.per_ip_per_hour' => 1000,
            'security.rate_limits.register.per_ip_per_hour' => 1000,
            'security.rate_limits.register.per_ip_per_day' => 1000,
        ]);
    }

    public function test_registration_creates_an_unverified_active_customer_and_sends_a_verification_email(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['district' => 'colombo', 'marketing_opt_in' => true]))
            ->assertStatus(202)
            ->assertExactJson(['success' => true, 'data' => ['status' => 'verification_sent']]);

        $user = User::query()->where('email', 'nimal@example.test')->firstOrFail();
        $this->assertSame(UserType::Customer, $user->type);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('Nimal', $user->customerProfile->first_name);
        $this->assertSame('colombo', $user->customerProfile->district->slug);
        $this->assertSame('sri_lankan', $user->customerProfile->nationality);
        $this->assertSame('199012345678', $user->customerProfile->national_id);
        $this->assertSame('1990-04-12', $user->customerProfile->date_of_birth->format('Y-m-d'));
        $this->assertSame('12 Galle Road', $user->customerProfile->address_line);
        $this->assertSame(config('security.consent_version'), $user->customerProfile->consent_version);
        $this->assertNotNull($user->customerProfile->consented_at);
        Notification::assertSentTo($user, VerifyCustomerEmail::class);
    }

    public function test_registration_does_not_log_the_user_in_and_sets_no_cookie(): void
    {
        $response = $this->postJson('/api/v1/auth/register', $this->registrationPayload());

        // Whatever cookies came back (anonymous session / CSRF token), they do not authenticate.
        $this->browser($this->cookiesFrom($response))->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_passwords_are_stored_as_argon2id_hashes(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload())->assertStatus(202);

        $stored = User::query()->where('email', 'nimal@example.test')->value('password');

        $this->assertNotSame(self::PASSWORD, $stored);
        $this->assertStringNotContainsString(self::PASSWORD, $stored);
        $this->assertSame('argon2id', Hash::info($stored)['algoName']);
        $this->assertTrue(Hash::check(self::PASSWORD, $stored));
    }

    public function test_registering_an_existing_email_looks_identical_and_creates_nothing(): void
    {
        Notification::fake();
        $existing = $this->customer('taken@example.test');

        $new = $this->postJson('/api/v1/auth/register', $this->registrationPayload(['email' => 'fresh@example.test']));
        $dupe = $this->postJson('/api/v1/auth/register', $this->registrationPayload(['email' => 'TAKEN@example.test']));

        $this->assertSame($new->status(), $dupe->status());
        $this->assertSame($new->json(), $dupe->json());
        $this->assertSame(1, User::query()->where('email', 'taken@example.test')->count());
        Notification::assertSentTo($existing, AccountAlreadyExists::class);
        Notification::assertNotSentTo($existing, VerifyCustomerEmail::class);
    }

    public function test_registration_ignores_privileged_fields_sent_by_the_client(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload([
            'type' => 'admin', 'user_type' => 'admin', 'status' => 'suspended', 'email_verified_at' => now()->toDateTimeString(),
            'roles' => ['super_admin'], 'role' => 'super_admin', 'is_admin' => true, 'public_id' => 'ATTACKERCHOSENID00000000A',
            'id' => 1, 'abilities' => ['users.manage'], 'remember_token' => 'x',
        ]))->assertStatus(202);

        $user = User::query()->where('email', 'nimal@example.test')->firstOrFail();
        $this->assertSame(UserType::Customer, $user->type);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertNull($user->email_verified_at);
        $this->assertNull($user->adminProfile);
        $this->assertNotSame('ATTACKERCHOSENID00000000A', $user->public_id);
        $this->assertSame([], $user->abilities());
        $this->assertDatabaseCount('user_roles', 0);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidRegistrations(): array
    {
        return [
            'terms not accepted' => [['terms_accepted' => false], 'terms_accepted'],
            'terms missing' => [['terms_accepted' => null], 'terms_accepted'],
            'password too short' => [['password' => 'sh0rt-1', 'password_confirmation' => 'sh0rt-1'], 'password'],
            'password mismatch' => [['password_confirmation' => 'something else entirely 1'], 'password'],
            'password too long (hash DoS)' => [['password' => str_repeat('a', 129), 'password_confirmation' => str_repeat('a', 129)], 'password'],
            'password is an array' => [['password' => ['x']], 'password'],
            'email is an array' => [['email' => ['a@b.test']], 'email'],
            'email malformed' => [['email' => 'not-an-email'], 'email'],
            'email too long' => [['email' => str_repeat('a', 250).'@example.test'], 'email'],
            'phone not E.164' => [['phone' => '12345'], 'phone'],
            'phone missing' => [['phone' => ''], 'phone'],
            'phone with letters' => [['phone' => '+9477abc4567'], 'phone'],
            'first name with markup' => [['first_name' => '<script>alert(1)</script>'], 'first_name'],
            'first name too long' => [['first_name' => str_repeat('a', 101)], 'first_name'],
            'last name missing' => [['last_name' => ''], 'last_name'],
            'unknown district' => [['district' => 'atlantis'], 'district'],
            'marketing not boolean' => [['marketing_opt_in' => 'maybe'], 'marketing_opt_in'],
        ];
    }

    /** @param  array<string, mixed>  $override */
    #[DataProvider('invalidRegistrations')]
    public function test_registration_rejects_invalid_input(array $override, string $field): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload($override))
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrorFor($field, 'errors');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_international_names_are_accepted(): void
    {
        foreach (['නිමල්', 'குமார்', "O'Brien-Smith Jr."] as $i => $name) {
            $this->postJson('/api/v1/auth/register', $this->registrationPayload(['first_name' => $name, 'email' => "n{$i}@example.test", 'phone' => '+9477000000'.$i]))
                ->assertStatus(202);
        }
        $this->assertDatabaseCount('users', 3);
    }

    public function test_login_returns_the_customer_and_sets_an_httponly_samesite_cookie(): void
    {
        $user = $this->customer('login@example.test');

        $response = $this->postJson('/api/v1/auth/login', ['email' => 'Login@Example.test', 'password' => self::PASSWORD])
            ->assertOk()
            ->assertJsonPath('data.id', $user->public_id)
            ->assertJsonPath('data.email', 'login@example.test')
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $cookie = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === 'cr_session');
        $this->assertNotNull($cookie, 'customer session cookie is cr_session');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_the_session_id_is_regenerated_on_login(): void
    {
        $user = $this->customer('fixation@example.test');

        $this->startSession();
        $before = session()->getId();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertOk();

        $this->assertNotSame($before, session()->getId(), 'session fixation: id must change at login');
    }

    public function test_every_kind_of_failed_login_looks_exactly_the_same(): void
    {
        $suspended = $this->customer('suspended@example.test');
        $suspended->forceFill(['status' => UserStatus::Suspended])->save();
        $this->customer('real@example.test');
        $admin = $this->admin('super_admin');

        $attempts = [
            'wrong password' => ['real@example.test', 'wrong password here'],
            'unknown email' => ['ghost@example.test', self::PASSWORD],
            'suspended account' => ['suspended@example.test', self::PASSWORD],
            'admin on customer endpoint' => [$admin->email, self::PASSWORD],
        ];

        $bodies = [];
        foreach ($attempts as $label => [$email, $password]) {
            $r = $this->postJson('/api/v1/auth/login', ['email' => $email, 'password' => $password]);
            $r->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
            $json = $r->json();
            unset($json['request_id']);
            $bodies[$label] = $json;
            $this->browser($this->cookiesFrom($r))->getJson('/api/v1/me')->assertUnauthorized(); // {$label}: no session was created
        }

        $this->assertCount(1, array_unique(array_map('serialize', $bodies)), 'failed logins must be indistinguishable');
    }

    public function test_login_validates_shape(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => ['x'], 'password' => 'p'])->assertStatus(422);
        $this->postJson('/api/v1/auth/login', ['email' => 'a@b.test', 'password' => str_repeat('x', 200)])->assertStatus(422);
        $this->postJson('/api/v1/auth/login', [])->assertStatus(422)->assertJsonValidationErrors(['email', 'password'], 'errors');
    }

    public function test_logout_ends_the_session(): void
    {
        $user = $this->customer('out@example.test');
        $cookies = $this->signIn('customer', $user->email);

        $this->browser($cookies)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.id', $user->public_id);
        $this->browser($cookies)->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->browser($cookies)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        $this->postJson('/api/v1/auth/logout')->assertUnauthorized();
    }

    public function test_email_verification_link_verifies_once_and_redirects_to_a_fixed_page(): void
    {
        $user = $this->customer('verify@example.test', verified: false);
        $url = VerifyCustomerEmail::url($user);

        $this->assertStringContainsString($user->public_id, $url);
        $this->assertStringNotContainsString('/'.$user->id.'/', $url, 'numeric id must not appear');

        $response = $this->get($url);
        $response->assertRedirect(rtrim((string) config('api.frontends.web'), '/').'/account?email_verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->get($url)->assertRedirect(); // idempotent
    }

    public function test_tampered_expired_or_foreign_verification_links_are_rejected(): void
    {
        $user = $this->customer('victim@example.test', verified: false);
        $other = $this->customer('other@example.test', verified: false);
        $admin = $this->admin('admin');
        $good = VerifyCustomerEmail::url($user);

        $this->getJson($good.'x')->assertForbidden();                                   // signature tampered
        $this->getJson(str_replace($user->public_id, $other->public_id, $good))->assertForbidden(); // id swapped
        $this->getJson(str_replace(sha1($user->email), sha1('wrong@example.test'), $good))->assertForbidden(); // hash swapped
        $this->assertContains($this->getJson('/api/v1/auth/email/verify/'.$user->id.'/'.sha1($user->email))->status(), [403, 404]); // unsigned, numeric id

        $this->travel(61)->minutes();
        $this->getJson($good)->assertForbidden();                                       // expired
        $this->travelBack();

        $adminLink = URL::temporarySignedRoute('customer.verification.verify', now()->addMinutes(5), ['user' => $admin->public_id, 'hash' => sha1($admin->email)]);
        $this->getJson($adminLink)->assertForbidden();                                  // validly signed, but not a customer

        $this->assertNull($user->fresh()->email_verified_at);
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_resend_verification_requires_login_and_skips_verified_users(): void
    {
        Notification::fake();
        $unverified = $this->customer('u@example.test', verified: false);
        $verified = $this->customer('v@example.test');

        $this->postJson('/api/v1/auth/email/verification-notification')->assertUnauthorized();

        $this->actingAsCustomer($unverified)->postJson('/api/v1/auth/email/verification-notification')->assertStatus(202);
        Notification::assertSentToTimes($unverified, VerifyCustomerEmail::class, 1);

        $this->actingAsCustomer($verified)->postJson('/api/v1/auth/email/verification-notification')->assertStatus(202);
        Notification::assertNotSentTo($verified, VerifyCustomerEmail::class);
    }

    public function test_forgot_password_never_reveals_whether_an_account_exists(): void
    {
        Notification::fake();
        $user = $this->customer('known@example.test');
        $admin = $this->admin('super_admin');

        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'known@example.test']);
        $unknown = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'nobody@example.test']);
        $forAdmin = $this->postJson('/api/v1/auth/forgot-password', ['email' => $admin->email]);

        foreach ([$known, $unknown, $forAdmin] as $r) {
            $r->assertStatus(202);
        }
        $this->assertSame($known->json('data'), $unknown->json('data'));
        $this->assertSame($known->json('data'), $forAdmin->json('data'));

        Notification::assertSentTo($user, ResetCustomerPassword::class);
        Notification::assertNotSentTo($admin, ResetCustomerPassword::class);
        Notification::assertCount(1);
    }

    public function test_password_reset_works_once_and_old_password_stops_working(): void
    {
        $user = $this->customer('reset@example.test');
        $token = Password::broker('customers')->createToken($user);
        $new = 'a brand new passphrase 42';

        $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => $new, 'password_confirmation' => $new])
            ->assertNoContent();

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => $new])->assertOk();

        // The token is single-use.
        $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => $new.'x', 'password_confirmation' => $new.'x'])
            ->assertStatus(422);
        $this->assertDatabaseHas('authentication_events', ['user_id' => $user->id, 'event' => 'password_changed']);
    }

    public function test_password_reset_rejects_bad_tokens_weak_passwords_and_other_accounts(): void
    {
        $user = $this->customer('r2@example.test');
        $other = $this->customer('r3@example.test');
        $token = Password::broker('customers')->createToken($user);
        $good = 'a brand new passphrase 42';

        $reset = fn (array $o) => $this->postJson('/api/v1/auth/reset-password', $o + ['email' => $user->email, 'token' => $token, 'password' => $good, 'password_confirmation' => $good]);

        $reset(['token' => 'not-the-token'])->assertStatus(422)->assertJsonValidationErrorFor('email', 'errors');
        $reset(['email' => $other->email])->assertStatus(422);                     // token belongs to someone else
        $reset(['email' => 'ghost@example.test'])->assertStatus(422);
        $reset(['password' => 'short', 'password_confirmation' => 'short'])->assertStatus(422)->assertJsonValidationErrorFor('password', 'errors');
        $reset(['password_confirmation' => 'different'])->assertStatus(422);
        $reset(['token' => ['x']])->assertStatus(422);

        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password), 'password unchanged by every failed attempt');
    }

    public function test_admin_accounts_cannot_use_the_customer_reset_flow(): void
    {
        $admin = $this->admin('super_admin');
        $token = Password::broker('customers')->createToken($admin);
        $new = 'a brand new passphrase 42';

        $this->postJson('/api/v1/auth/reset-password', ['email' => $admin->email, 'token' => $token, 'password' => $new, 'password_confirmation' => $new])
            ->assertStatus(422);

        $this->assertTrue(Hash::check(self::PASSWORD, $admin->fresh()->password));
    }
}
