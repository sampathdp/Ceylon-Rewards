<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Partners\Models\Partner;
use App\Shared\Logging\RedactSensitiveData;
use App\Shared\Logging\StructuredLogging;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Log\Logger as IlluminateLogger;
use Illuminate\Support\Facades\Log;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class StructuredLoggingTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    public function test_every_file_and_stream_channel_redacts_through_the_tap(): void
    {
        foreach (['single', 'daily', 'stderr'] as $channel) {
            $this->assertContains(StructuredLogging::class, config("logging.channels.{$channel}.tap"), "{$channel} must redact");
        }
    }

    public function test_the_tap_installs_the_redaction_processor_so_secrets_never_reach_a_handler(): void
    {
        $handler = new TestHandler;
        $logger = new IlluminateLogger(new Logger('test', [$handler]));

        (new StructuredLogging)($logger);
        $logger->info('login attempt', ['email' => 'person@example.test', 'password' => 'hunter2', 'route' => 'customer.login']);

        $record = $handler->getRecords()[0];
        $this->assertSame(RedactSensitiveData::MASK, $record->context['password']);
        $this->assertSame(RedactSensitiveData::MASK, $record->context['email']);
        $this->assertSame('customer.login', $record->context['route']);
    }

    public function test_each_api_request_logs_one_structured_line_without_body_query_or_concrete_path(): void
    {
        $this->seedAccess();
        $partner = Partner::factory()->create();
        $admin = $this->admin('admin');

        $captured = [];
        Log::shouldReceive('shareContext')->andReturnNull();
        Log::shouldReceive('log')->andReturnUsing(function (string $level, string $message, array $context) use (&$captured): void {
            if ($message === 'api.request') {
                $captured[] = [$level, $context];
            }
        });

        $this->actingAsAdmin($admin)->getJson('/api/v1/admin/partners/'.$partner->public_id.'?q=secret-search&token=abc')->assertOk();
        $this->getJson('/api/v1/admin/partners/01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertNotFound();

        $this->assertCount(2, $captured);

        [$level, $ok] = $captured[0];
        $this->assertSame('info', $level);
        $this->assertSame('admin.partners.show', $ok['route']);
        $this->assertSame('api/v1/admin/partners/{partner}', $ok['uri']);
        $this->assertSame(200, $ok['status']);
        $this->assertSame('admin', $ok['actor_type']);
        $this->assertSame($admin->public_id, $ok['actor_id']);
        $this->assertIsInt($ok['duration_ms']);

        $this->assertSame('notice', $captured[1][0], 'client errors are notices, not errors');
        $this->assertSame(404, $captured[1][1]['status']);

        $serialized = json_encode($captured);
        $this->assertStringNotContainsString($partner->public_id, $serialized, 'concrete ids are not logged');
        $this->assertStringNotContainsString('secret-search', $serialized);
        $this->assertStringNotContainsString('token', $serialized);
        $this->assertStringNotContainsString($admin->email, $serialized);
    }

    public function test_anonymous_callers_are_labelled_in_the_log(): void
    {
        $captured = [];
        Log::shouldReceive('shareContext')->andReturnNull();
        Log::shouldReceive('log')->andReturnUsing(function (string $level, string $message, array $context) use (&$captured): void {
            $captured[] = [$level, $message, $context];
        });

        $this->getJson('/api/v1/admin/partners')->assertUnauthorized();

        [$level, $message, $context] = $captured[0];
        $this->assertSame('notice', $level);
        $this->assertSame('api.request', $message);
        $this->assertSame('anonymous', $context['actor_type']);
        $this->assertNull($context['actor_id']);
    }
}
