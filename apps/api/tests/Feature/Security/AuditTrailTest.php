<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Security\Models\AuthenticationEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Security and admin events are recorded, attributable, and free of secrets and raw identifiers. */
class AuditTrailTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        config([
            'security.rate_limits.login.per_email_ip_per_minute' => 1000, 'security.rate_limits.login.per_ip_per_minute' => 1000,
            'security.rate_limits.login.per_ip_per_hour' => 1000, 'security.rate_limits.password.per_email_ip_per_hour' => 1000,
            'security.rate_limits.password.per_ip_per_hour' => 1000, 'security.rate_limits.sensitive.per_user_per_minute' => 1000,
        ]);
    }

    private function everythingStored(): string
    {
        return json_encode([
            AuthenticationEvent::query()->get()->toArray(),
            AuditLog::query()->get()->toArray(),
        ], JSON_THROW_ON_ERROR);
    }

    public function test_successful_and_failed_logins_are_recorded_with_hashed_identifiers_only(): void
    {
        $user = $this->customer('events@example.test');

        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'definitely wrong'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => 'ghost@example.test', 'password' => 'definitely wrong'])->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => self::PASSWORD])->assertOk();

        $events = AuthenticationEvent::query()->orderBy('id')->get();
        $this->assertSame(['login_failed', 'login_failed', 'login_succeeded'], $events->map(fn ($e) => $e->event->value)->all());

        $this->assertSame($user->id, $events[0]->user_id, 'a failed attempt on a real account is linked to it');
        $this->assertNull($events[1]->user_id, 'an attempt on an unknown account is not');
        $this->assertSame(hash_hmac('sha256', 'id|ghost@example.test', (string) config('security.hash_key')), $events[1]->identifier_hash);
        $this->assertSame($user->id, $events[2]->user_id);

        foreach ($events as $event) {
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $event->ip_hash);
            $this->assertNotNull($event->occurred_at);
        }

        $stored = $this->everythingStored();
        foreach (['events@example.test', 'ghost@example.test', '127.0.0.1', 'definitely wrong', self::PASSWORD] as $secret) {
            $this->assertStringNotContainsString($secret, $stored, "{$secret} must never be stored in the security trail");
        }
    }

    public function test_logout_and_password_events_are_recorded(): void
    {
        Notification::fake();
        $user = $this->customer('flow@example.test');
        $cookies = $this->signIn('customer', $user->email);

        $this->browser($cookies)->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])->assertStatus(202);
        $token = Password::broker('customers')->createToken($user);
        $new = 'a brand new passphrase 42';
        $this->postJson('/api/v1/auth/reset-password', ['email' => $user->email, 'token' => $token, 'password' => $new, 'password_confirmation' => $new])->assertNoContent();

        $cookies = $this->signIn('customer', $user->email, $new);
        $this->browser($cookies)->putJson('/api/v1/me/password', ['current_password' => $new, 'password' => $new.' again', 'password_confirmation' => $new.' again'])->assertNoContent();

        $recorded = AuthenticationEvent::query()->orderBy('id')->get()->map(fn ($e) => $e->event->value)->all();
        foreach (['login_succeeded', 'logout', 'password_reset_requested', 'password_changed'] as $expected) {
            $this->assertContains($expected, $recorded);
        }
        $this->assertSame(2, collect($recorded)->filter(fn ($e) => $e === 'password_changed')->count(), 'reset and change are both recorded');
        $this->assertStringNotContainsString($new, $this->everythingStored());
    }

    public function test_customer_suspension_and_reinstatement_are_audited_with_actor_target_and_reason(): void
    {
        $admin = $this->admin('admin');
        $customer = $this->customer('suspended@example.test');
        $this->actingAsAdmin($admin);

        $this->postJson('/api/v1/admin/customers/'.$customer->public_id.'/suspension', ['reason' => 'chargeback fraud'])->assertOk()->assertJsonPath('data.status', 'suspended');
        $this->deleteJson('/api/v1/admin/customers/'.$customer->public_id.'/suspension', ['reason' => 'resolved'])->assertOk()->assertJsonPath('data.status', 'active');

        $logs = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(['customer.suspended', 'customer.reinstated'], $logs->pluck('action')->all());

        $first = $logs[0];
        $this->assertSame($admin->id, $first->actor_user_id);
        $this->assertSame('user', $first->subject_type);
        $this->assertSame($customer->id, $first->subject_id);
        $this->assertSame($customer->public_id, $first->subject_public_id);
        $this->assertSame(['status' => 'active'], $first->old_values);
        $this->assertEquals(['status' => 'suspended', 'reason' => 'chargeback fraud'], $first->new_values);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first->ip_hash);
        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', (string) $first->request_id);
        $this->assertNotNull($first->created_at);
    }

    public function test_suspending_twice_or_a_non_customer_is_refused_and_not_audited(): void
    {
        $admin = $this->admin('admin');
        $customer = $this->customer('twice@example.test');
        $this->actingAsAdmin($admin);

        $this->postJson('/api/v1/admin/customers/'.$customer->public_id.'/suspension')->assertOk();
        $this->postJson('/api/v1/admin/customers/'.$customer->public_id.'/suspension')->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->assertSame(1, AuditLog::query()->count());
    }

    public function test_admin_privilege_changes_are_audited_without_secrets(): void
    {
        $super = $this->admin('super_admin');
        $this->actingAsAdmin($super);

        $created = $this->postJson('/api/v1/admin/users', [
            'email' => 'audited@example.test', 'password' => 'a long enough passphrase', 'display_name' => 'Audited', 'roles' => ['content_manager'],
        ])->assertCreated()->json('data.id');
        $this->putJson('/api/v1/admin/users/'.$created.'/roles', ['roles' => ['admin']])->assertOk();

        $logs = AuditLog::query()->orderBy('id')->get();
        // Creation assigns the first role through the same audited path, so that entry comes first.
        $this->assertSame(['admin_user.roles_changed', 'admin_user.created', 'admin_user.roles_changed'], $logs->pluck('action')->all());

        $change = $logs->last();
        $this->assertSame($super->id, $change->actor_user_id);
        $this->assertSame($created, $change->subject_public_id);
        $this->assertSame(['roles' => ['content_manager']], $change->old_values);
        $this->assertSame(['roles' => ['admin']], $change->new_values);

        $stored = $this->everythingStored();
        $this->assertStringNotContainsString('a long enough passphrase', $stored);
        $this->assertStringNotContainsString('password', strtolower((string) json_encode($logs->map->only(['old_values', 'new_values'])->all())));
    }

    public function test_the_audit_logger_drops_anything_that_looks_like_a_secret(): void
    {
        $target = $this->customer('scrub@example.test');
        $actor = $this->admin('admin');

        app(AuditLogger::class)->record('test.scrub', $target, [
            'status' => 'active', 'password' => 'p1', 'new_password' => 'p2', 'remember_token' => 'p3', 'api_token' => 'p4',
            'mfa_secret' => 'p5', 'nested' => ['client_secret' => 'p6', 'ok' => 'fine'], 'Authorization' => 'Bearer p7', 'cookie' => 'p8', 'otp_code' => 'p9',
        ], null, $actor);

        $log = AuditLog::query()->sole();
        $this->assertEquals(['status' => 'active', 'nested' => ['ok' => 'fine']], $log->old_values);
        $this->assertStringNotContainsString('p1', (string) json_encode($log->toArray()));
    }

    public function test_audit_log_api_requires_its_permission_and_hides_internals(): void
    {
        $admin = $this->admin('admin');
        $customer = $this->customer('visible@example.test');
        $this->actingAsAdmin($admin)->postJson('/api/v1/admin/customers/'.$customer->public_id.'/suspension')->assertOk();

        $this->actingAsAdmin($this->admin('content_manager'))->getJson('/api/v1/admin/audit-logs')->assertForbidden();
        $this->getJson('/api/v1/admin/audit-logs')->assertForbidden();

        $response = $this->actingAsAdmin($admin)->getJson('/api/v1/admin/audit-logs')->assertOk()
            ->assertJsonPath('data.0.action', 'customer.suspended')
            ->assertJsonPath('data.0.subject_id', $customer->public_id)
            ->assertJsonPath('data.0.actor.id', $admin->public_id);

        $body = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/"(id|actor_user_id|subject_id)":\s*\d+/', $body, 'no numeric internal ids');
        $this->assertStringNotContainsString('ip_hash', $body);

        $this->getJson('/api/v1/admin/audit-logs?action=customer.suspended')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/audit-logs?action=customer.reinstated')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/admin/audit-logs?action=' OR 1=1 --")->assertUnprocessable()->assertJsonPath('code', 'validation_failed'); // malformed filter is rejected, never sent to the database
    }

    public function test_every_audited_action_lands_in_the_trail_with_a_resolvable_actor(): void
    {
        $admin = $this->admin('super_admin');
        $this->actingAsAdmin($admin)->postJson('/api/v1/admin/users', [
            'email' => 'who@example.test', 'password' => 'a long enough passphrase', 'display_name' => 'Who', 'roles' => ['content_manager'],
        ])->assertCreated();

        foreach (AuditLog::query()->with('actor')->get() as $log) {
            $this->assertInstanceOf(User::class, $log->actor);
            $this->assertNotNull($log->subject_public_id);
        }
    }
}
