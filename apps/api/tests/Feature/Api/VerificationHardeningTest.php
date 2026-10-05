<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Media\Models\MediaFile;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\TestCase;

/** Findings from the security review of card verification, pinned as tests. */
class VerificationHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_client_cannot_dodge_the_lockout_by_spoofing_forwarded_headers(): void
    {
        $limit = (int) config('security.rate_limits.card_verify.invalid_per_window');

        for ($i = 0; $i < $limit; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => "10.0.0.{$i}", 'HTTP_X_REAL_IP' => "10.1.0.{$i}"])
                ->postJson('/api/v1/verify', ['token' => 'nope'])->assertOk();
        }

        // Proxy headers are only honoured from configured trusted proxies (TRUSTED_PROXIES), so a
        // fresh "address" in the header does not give a fresh allowance.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '10.9.9.9'])
            ->postJson('/api/v1/verify', ['token' => 'nope'])->assertStatus(429);
    }

    public function test_a_failing_log_table_never_changes_or_blocks_the_verdict(): void
    {
        Event::listen('eloquent.creating: '.VerificationLog::class, static function (): never {
            throw new RuntimeException('log table unavailable');
        });

        $this->postJson('/api/v1/verify', ['token' => bin2hex(random_bytes(16))])
            ->assertOk()->assertJsonPath('data.result', 'invalid');

        Event::forget('eloquent.creating: '.VerificationLog::class);
    }

    public function test_old_verification_logs_are_pruned_and_recent_ones_kept(): void
    {
        $make = static fn (string $when) => VerificationLog::factory()->create(['verified_at' => $when]);
        $old = $make(now()->subDays(200)->toDateTimeString());
        $edge = $make(now()->subDays(179)->toDateTimeString());
        $fresh = $make(now()->toDateTimeString());

        $this->artisan('verification:prune')->expectsOutputToContain('Verification logs deleted')->assertSuccessful();

        $this->assertDatabaseMissing('verification_logs', ['id' => $old->id]);
        $this->assertDatabaseHas('verification_logs', ['id' => $edge->id]);
        $this->assertDatabaseHas('verification_logs', ['id' => $fresh->id]);

        $this->artisan('verification:prune', ['--days' => 0])->assertFailed();
        $this->artisan('verification:prune', ['--days' => 1])->assertSuccessful();
        $this->assertDatabaseMissing('verification_logs', ['id' => $edge->id]);
        $this->assertDatabaseHas('verification_logs', ['id' => $fresh->id]);
    }

    public function test_pruning_is_scheduled(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('verification:prune')->assertSuccessful();
    }

    public function test_photo_links_do_not_reveal_whether_an_id_exists_without_a_valid_signature(): void
    {
        $real = MediaFile::factory()->private()->create();

        $known = $this->get('/api/v1/verify/photo/'.$real->public_id);
        $unknown = $this->get('/api/v1/verify/photo/01ARZ3NDEKTSV4RRFFQ69G5FAV');

        $known->assertForbidden();
        $unknown->assertForbidden();
        $this->assertSame($known->status(), $unknown->status(), 'an unsigned request learns nothing about which ids exist');
    }
}
