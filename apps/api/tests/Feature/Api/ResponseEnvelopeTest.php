<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Partners\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Every JSON response has one of two shapes: `{success: true, data}` or an RFC 9457 problem with `success: false`. */
class ResponseEnvelopeTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    public function test_success_flag_comes_first_on_single_collection_and_created_responses(): void
    {
        $this->seedAccess();
        $partner = Partner::factory()->active()->create();
        $this->actingAsAdmin($this->admin('admin'));

        $single = $this->getJson('/api/v1/admin/partners/'.$partner->public_id)->assertOk();
        $collection = $this->getJson('/api/v1/admin/partners')->assertOk();
        $created = $this->postJson('/api/v1/admin/partners', ['business_name' => 'Fresh Partner'])->assertCreated();

        foreach ([$single, $collection, $created] as $response) {
            $this->assertSame(true, $response->json('success'));
            $this->assertSame('success', array_key_first($response->json()), 'the flag is the first key');
            $this->assertArrayHasKey('data', $response->json());
        }
        $this->assertArrayHasKey('meta', $collection->json());
        $this->assertArrayHasKey('links', $collection->json());
    }

    public function test_no_content_responses_have_no_body(): void
    {
        $this->seedAccess();
        $draft = Partner::factory()->create();
        $this->actingAsAdmin($this->admin('admin'));

        $response = $this->deleteJson('/api/v1/admin/partners/'.$draft->public_id)->assertNoContent();

        $this->assertSame('', (string) $response->getContent());
    }

    public function test_error_responses_are_problem_json_with_success_false_and_a_request_id(): void
    {
        $this->seedAccess();
        $this->actingAsAdmin($this->admin('admin'));

        $cases = [
            [$this->getJson('/api/v1/admin/partners/01ARZ3NDEKTSV4RRFFQ69G5FAV'), 404, 'not_found'],
            [$this->postJson('/api/v1/admin/partners', []), 422, 'validation_failed'],
            [$this->getJson('/api/v1/does-not-exist'), 404, 'not_found'],
            [$this->postJson('/api/v1/admin/audit-logs'), 405, 'method_not_allowed'],
        ];

        foreach ($cases as [$response, $status, $code]) {
            $response->assertStatus($status)
                ->assertHeader('Content-Type', 'application/problem+json')
                ->assertJsonPath('success', false)
                ->assertJsonPath('code', $code)
                ->assertJsonStructure(['type', 'title', 'status', 'detail', 'request_id']);
            $this->assertArrayNotHasKey('data', $response->json());
        }

        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/admin/partners')->assertUnauthorized()->assertJsonPath('success', false);
    }

    public function test_validation_errors_list_each_failing_field(): void
    {
        $this->seedAccess();
        $this->actingAsAdmin($this->admin('admin'));

        $this->postJson('/api/v1/admin/partners', ['business_name' => 'x', 'website_url' => 'nope'])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['business_name', 'website_url']]);
    }

    public function test_unexpected_exceptions_never_leak_details_even_in_debug_mode(): void
    {
        config(['app.debug' => true]);
        Route::middleware('api')->get('/api/v1/_boom', static function (): never {
            throw new RuntimeException('SQLSTATE[HY000] secret internals at /var/www/app/Secret.php');
        });

        $response = $this->getJson('/api/v1/_boom')->assertStatus(500);

        $response->assertJsonPath('success', false)->assertJsonPath('code', 'server_error');
        $body = (string) $response->getContent();
        foreach (['SQLSTATE', 'secret internals', 'Secret.php', 'trace', 'exception', '/var/www'] as $leak) {
            $this->assertStringNotContainsString($leak, $body);
        }
    }
}
