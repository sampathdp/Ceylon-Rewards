<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Modules\Access\Models\Role;
use App\Modules\Access\Services\Totp;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneProof;
use App\Shared\Http\Middleware\EnforceAdminSessionLifetime;
use App\Shared\Http\Middleware\RequireAdminMfa;
use App\Shared\Support\PhoneNumber;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;

/**
 * Helpers for the security test suite: real actors (customers, admins with real
 * roles) and a tiny "browser" that carries the session cookies a response set.
 */
trait InteractsWithSecurity
{
    public const PASSWORD = 'correct horse battery staple';

    public const MFA_SECRET = 'JBSWY3DPEHPK3PXP';

    protected function seedAccess(): void
    {
        $this->seed(ReferenceDataSeeder::class);
    }

    protected function customer(?string $email = null, bool $verified = true): User
    {
        $attributes = [
            'password' => Hash::make(self::PASSWORD),
            'email_verified_at' => $verified ? now() : null,
        ];
        if ($email !== null) {
            $attributes['email'] = $email;
        }

        return User::factory()->customer()->create($attributes);
    }

    /** An active admin holding the given roles (seeded roles: super_admin, admin, content_manager). */
    protected function admin(string ...$roles): User
    {
        $admin = User::factory()->admin()->create(['password' => Hash::make(self::PASSWORD)]);
        $admin->adminProfile->forceFill([
            'mfa_secret' => self::MFA_SECRET,
            'mfa_recovery_codes' => '[]',
            'mfa_confirmed_at' => now(),
        ])->save();

        if ($roles !== []) {
            $admin->adminProfile->roles()->attach(Role::query()->whereIn('name', $roles)->pluck('id'));
        }

        return $admin->fresh();
    }

    protected function actingAsAdmin(User $admin): static
    {
        $this->flushSession();

        return $this->actingAs($admin, 'admin')
            ->withSession([
                EnforceAdminSessionLifetime::SESSION_KEY => now()->timestamp,
                RequireAdminMfa::SESSION_KEY => $admin->id.':'.($admin->adminProfile?->mfa_version ?? 0),
            ]);
    }

    protected function actingAsCustomer(User $customer): static
    {
        $this->flushSession();

        return $this->actingAs($customer, 'customer');
    }

    /**
     * The cookies a response asked the browser to store, ready to send back.
     *
     * @return array<string, string>
     */
    protected function cookiesFrom(TestResponse $response): array
    {
        $cookies = [];
        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getValue() !== null && $cookie->getValue() !== '' && $cookie->getExpiresTime() !== 1) {
                $cookies[$cookie->getName()] = (string) $cookie->getValue();
            }
        }

        return $cookies;
    }

    /** Act as this browser (its cookies only) for the following requests. @param array<string, string> $cookies */
    protected function browser(array $cookies): static
    {
        $this->unencryptedCookies = $cookies;
        $this->withCredentials(); // JSON requests only carry cookies when credentials are enabled
        // A real browser request reaches a fresh PHP process; the test app is long-lived, so drop cached guard users.
        $this->app['auth']->forgetGuards();
        $this->app['session']->driver()->flush(); // the long-lived test Store would otherwise merge the previous request's attributes

        return $this;
    }

    /**
     * Sign in over HTTP and return the browser's cookies.
     *
     * @return array<string, string>
     */
    protected function signIn(string $surface, string $email, string $password = self::PASSWORD, array $extra = []): array
    {
        $this->browser([]);
        $path = $surface === 'admin' ? '/api/v1/admin/auth/login' : '/api/v1/auth/login';
        $response = $this->postJson($path, ['email' => $email, 'password' => $password] + $extra);
        if ($surface === 'admin') {
            $response->assertStatus(202)->assertJsonPath('data.mfa_state', 'challenge');
            $cookies = $this->cookiesFrom($response);
            $verified = $this->browser($cookies)->postJson('/api/v1/admin/auth/mfa/verify', [
                'code' => Totp::at(self::MFA_SECRET, intdiv(now()->timestamp, 30)),
            ])->assertOk();

            return $this->cookiesFrom($verified) + $cookies;
        }
        $response->assertOk();

        return $this->cookiesFrom($response);
    }

    /** @param array<string, mixed> $overrides @return array<string, mixed> */
    protected function registrationPayload(array $overrides = []): array
    {
        $payload = $overrides + [
            'first_name' => 'Nimal',
            'last_name' => 'Perera',
            'nationality' => 'sri_lankan',
            'national_id' => '199012345678',
            'date_of_birth' => '1990-04-12',
            'address_line' => '12 Galle Road',
            'district' => 'colombo',
            'email' => 'nimal@example.test',
            'phone' => '+94771234567',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'terms_accepted' => true,
        ];

        // A valid proof that the number was confirmed by SMS, unless the test sets its own (or none).
        if (! array_key_exists('phone_verification_token', $payload) && isset($payload['phone'])) {
            $payload['phone_verification_token'] = PhoneProof::issue(PhoneNumber::normalize((string) $payload['phone']));
        }

        return $payload;
    }
}
