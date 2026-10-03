<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ProblemResponseTest extends TestCase
{
    public function test_unknown_route_is_problem_json_without_internals(): void
    {
        $response = $this->get('/api/v1/does-not-exist');

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonStructure(['type', 'title', 'status', 'detail', 'code', 'request_id'])
            ->assertJsonPath('code', 'not_found')
            ->assertJsonPath('status', 404);
    }

    public function test_unversioned_api_does_not_exist(): void
    {
        $this->get('/api/health')->assertNotFound();
        $this->get('/health')->assertNotFound();
    }

    public function test_wrong_method_is_405_problem_json(): void
    {
        $this->postJson('/api/v1/health')
            ->assertStatus(405)
            ->assertJsonPath('code', 'method_not_allowed');
    }

    public function test_html_accept_header_still_gets_json(): void
    {
        $this->get('/api/v1/health', ['Accept' => 'text/html'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json');
    }
}
