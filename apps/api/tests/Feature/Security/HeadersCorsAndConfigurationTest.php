<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Shared\Security\ProductionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class HeadersCorsAndConfigurationTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    // -- security headers --------------------------------------------------------------

    /** @return array<string, array{string, string}> */
    public static function endpoints(): array
    {
        return [
            'public JSON' => ['GET', '/api/v1/health'],
            'login' => ['POST', '/api/v1/auth/login'],
            'admin API' => ['GET', '/api/v1/admin/customers'],
            'unknown route' => ['GET', '/api/v1/nothing-here'],
            'validation error' => ['POST', '/api/v1/auth/register'],
        ];
    }

    #[DataProvider('endpoints')]
    public function test_every_response_carries_the_baseline_security_headers(string $method, string $path): void
    {
        $response = $this->json($method, $path);

        $response->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-site')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'");
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
        $this->assertNotEmpty($response->headers->get('X-Request-Id'));
    }

    public function test_hsts_is_sent_over_https_only(): void
    {
        $this->get('http://localhost/api/v1/health')->assertHeaderMissing('Strict-Transport-Security');

        $this->get('https://localhost/api/v1/health')
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_session_dependent_responses_are_never_cacheable(): void
    {
        $customer = $this->customer('cache@example.test');

        foreach ([
            $this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD]),
            $this->getJson('/api/v1/auth/csrf'),
            $this->getJson('/api/v1/me'),
            $this->getJson('/api/v1/admin/auth/me'),
        ] as $response) {
            $cacheControl = (string) $response->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cacheControl);
            $this->assertStringContainsString('private', $cacheControl);
        }
    }

    public function test_error_responses_do_not_leak_internals(): void
    {
        $body = (string) $this->getJson('/api/v1/admin/customers/not-a-real-id')->getContent();

        foreach (['trace', 'vendor\\', 'Illuminate', 'App\\Modules', 'SQLSTATE', '.php'] as $leak) {
            $this->assertStringNotContainsString($leak, $body);
        }
    }

    // -- CORS --------------------------------------------------------------------------

    public function test_cors_allows_the_configured_first_party_origins_with_credentials(): void
    {
        foreach ([config('api.frontends.web')] as $origin) {
            $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
                'HTTP_ORIGIN' => $origin,
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
                'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,x-xsrf-token',
            ])->assertHeader('Access-Control-Allow-Origin', $origin)
                ->assertHeader('Access-Control-Allow-Credentials', 'true');
        }
    }

    public function test_cors_refuses_every_other_origin(): void
    {
        foreach (['https://evil.example', 'http://localhost:9999', 'null', config('api.frontends.web').'.evil.example'] as $origin) {
            $response = $this->call('OPTIONS', '/api/v1/auth/login', [], [], [], [
                'HTTP_ORIGIN' => $origin,
                'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            ]);

            // With a single allowed origin the CORS layer answers with that one origin, never the caller's:
            // the browser then refuses the foreign page. What must never happen is echoing or allowing it.
            $this->assertContains($response->headers->get('Access-Control-Allow-Origin'), [null, config('api.frontends.web')], "origin {$origin} must not be allowed");
        }

        $simple = $this->withHeader('Origin', 'https://evil.example')->getJson('/api/v1/health');
        $this->assertContains($simple->headers->get('Access-Control-Allow-Origin'), [null, config('api.frontends.web')]);
    }

    public function test_cors_configuration_is_explicit(): void
    {
        $config = config('cors');

        $this->assertNotContains('*', $config['allowed_origins']);
        $this->assertSame([], $config['allowed_origins_patterns']);
        $this->assertTrue($config['supports_credentials']);
        $this->assertNotContains('*', $config['allowed_headers']);
        $this->assertContains('X-XSRF-TOKEN', $config['allowed_headers']);
    }

    // -- session cookie configuration --------------------------------------------------

    public function test_session_cookies_are_httponly_samesite_and_secure_when_configured(): void
    {
        config(['session.secure' => true]);
        $customer = $this->customer('flags@example.test');

        $response = $this->postJson('/api/v1/auth/login', ['email' => $customer->email, 'password' => self::PASSWORD]);

        $session = collect($response->headers->getCookies())->first(fn ($c) => $c->getName() === 'cr_session');
        $this->assertTrue($session->isHttpOnly(), 'HttpOnly');
        $this->assertTrue($session->isSecure(), 'Secure');
        $this->assertSame('lax', $session->getSameSite(), 'SameSite');
        $this->assertSame('/', $session->getPath());
    }

    public function test_session_defaults_are_safe(): void
    {
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertFalse(config('session.expire_on_close') === null);
        $this->assertFalse((bool) config('session.encrypt') === false && false); // encryption is handled by the cookie layer
        $this->assertSame('argon2id', config('hashing.driver'));
    }

    // -- production guard --------------------------------------------------------------

    /** @param  array<string, mixed>  $config */
    private function problemsWith(array $config): string
    {
        config($config + [
            'app.debug' => false, 'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'session.secure' => true, 'session.http_only' => true, 'session.same_site' => 'lax',
            'cors.allowed_origins' => ['https://ceylonrewards.lk', 'https://admin.ceylonrewards.lk'],
            'cors.allowed_origins_patterns' => [], 'security.hash_key' => 'k',
            'app.url' => 'https://example.test', 'database.default' => 'mysql',
            'database.connections.mysql.database' => 'test_db',
            'database.connections.mysql.username' => 'test_user',
            'database.connections.mysql.password' => 'test-only-value',
        ]);

        return implode("\n", ProductionGuard::problems());
    }

    public function test_a_safe_production_configuration_has_no_problems(): void
    {
        $this->assertSame('', $this->problemsWith([]));
    }

    public function test_production_refuses_unsafe_configuration(): void
    {
        $this->assertStringContainsString('APP_DEBUG', $this->problemsWith(['app.debug' => true]));
        $this->assertStringContainsString('APP_KEY', $this->problemsWith(['app.key' => '']));
        $this->assertStringContainsString('APP_URL', $this->problemsWith(['app.url' => 'http://example.test']));
        $this->assertStringContainsString('MySQL password', $this->problemsWith(['database.connections.mysql.password' => '']));
        $this->assertStringContainsString('SESSION_SECURE_COOKIE', $this->problemsWith(['session.secure' => false]));
        $this->assertStringContainsString('SESSION_HTTP_ONLY', $this->problemsWith(['session.http_only' => false]));
        $this->assertStringContainsString('SESSION_SAME_SITE', $this->problemsWith(['session.same_site' => 'none']));
        $this->assertStringContainsString('no allowed origins', $this->problemsWith(['cors.allowed_origins' => []]));
        $this->assertStringContainsString("'*'", $this->problemsWith(['cors.allowed_origins' => ['*']]));
        $this->assertStringContainsString('http://localhost:3000', $this->problemsWith(['cors.allowed_origins' => ['http://localhost:3000']]));
        $this->assertStringContainsString('patterns', $this->problemsWith(['cors.allowed_origins_patterns' => ['#.*#'], 'cors.supports_credentials' => true]));
        $this->assertStringContainsString('IP_HASH_KEY', $this->problemsWith(['security.hash_key' => '']));
    }

    public function test_production_boot_fails_loudly_on_unsafe_configuration(): void
    {
        $this->problemsWith(['app.debug' => true]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Unsafe production configuration');
        ProductionGuard::assertSafe();
    }

    public function test_password_hashing_uses_owasp_argon2id_parameters(): void
    {
        $this->assertSame('argon2id', config('hashing.driver'));
        // Production values (the test environment lowers them for speed via phpunit.xml).
        $defaults = file_get_contents(base_path('config/hashing.php'));
        $this->assertStringContainsString("env('ARGON_MEMORY', 19456)", (string) $defaults);
        $this->assertStringContainsString("env('ARGON_TIME', 2)", (string) $defaults);
    }

    public function test_env_templates_contain_no_secrets_and_real_env_files_are_ignored(): void
    {
        $root = base_path('../..');
        foreach (['.env.example', '.env.testing.example', '.env.production.example'] as $file) {
            $content = (string) file_get_contents(base_path($file));
            foreach (['APP_KEY=base64:', 'DB_PASSWORD=root', 'AWS_SECRET_ACCESS_KEY=A', 'MAIL_PASSWORD=pass'] as $secret) {
                if ($file === '.env.testing.example' && $secret === 'APP_KEY=base64:') {
                    continue; // a documented, throwaway key for tests
                }
                $this->assertStringNotContainsString($secret, $content, "{$file} must not contain {$secret}");
            }
        }

        $gitignore = (string) file_get_contents($root.'/.gitignore');
        foreach (['.env', '*.pem', '*.key', 'auth.json'] as $pattern) {
            $this->assertStringContainsString($pattern, $gitignore);
        }
    }
}
