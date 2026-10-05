<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_readiness_endpoint_reports_ok_with_dependency_checks(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['success' => true, 'data' => ['status' => 'ok', 'checks' => ['database' => true, 'cache' => true]]])
            ->assertHeaderContains('Cache-Control', 'no-store');
    }

    public function test_responses_carry_request_id_and_security_headers(): void
    {
        $response = $this->getJson('/api/v1/health', ['X-Request-Id' => 'abcdef123456']);

        $response->assertHeader('X-Request-Id', 'abcdef123456')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_malformed_request_id_is_replaced(): void
    {
        $response = $this->getJson('/api/v1/health', ['X-Request-Id' => "bad id\x01"]);

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', (string) $response->headers->get('X-Request-Id'));
    }

    public function test_global_rate_limit_returns_problem_json(): void
    {
        config(['api.rate_limits.global_per_minute' => 2]);

        $this->getJson('/api/v1/health')->assertOk();
        $this->getJson('/api/v1/health')->assertOk();

        $this->getJson('/api/v1/health')
            ->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('code', 'rate_limited');
    }
}
