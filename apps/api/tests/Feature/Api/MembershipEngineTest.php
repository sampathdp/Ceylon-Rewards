<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\ActivateMembership;
use App\Modules\Membership\Actions\CreateMembership;
use App\Modules\Membership\Actions\ExpireDueMemberships;
use App\Modules\Membership\Actions\RenewMembership;
use App\Modules\Membership\Actions\SuspendMembership;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Events\MembershipActivated;
use App\Modules\Membership\Events\MembershipExpired;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Verification\Actions\VerifyCardCredential;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * The membership lifecycle as one engine: create, activate, expire, suspend, reinstate,
 * renew, and the verification decision that depends on all of them. The backend is the
 * only authority: statuses and dates come from the database and the clock.
 *
 * Time-sensitive tests freeze the clock at NOW and travel from there, so boundaries
 * ("exactly at expiry", "one second before") are exact, not approximate.
 */
class MembershipEngineTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private const NOW = '2026-03-15 10:00:00';

    private User $admin;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->travelTo(Carbon::parse(self::NOW, 'UTC'));
        $this->admin = $this->admin('admin');
        $this->customer = $this->customer('member@example.test');
    }

    private function plan(int $months = 12, int $price = 500_000, array $state = []): MembershipPlan
    {
        return MembershipPlan::factory()->create(['duration_months' => $months, 'price_minor' => $price] + $state);
    }

    private function create(?MembershipPlan $plan = null, bool $activate = true, ?User $customer = null, ?Carbon $startsAt = null): Membership
    {
        return app(CreateMembership::class)($this->admin, ($customer ?? $this->customer)->public_id, ($plan ?? $this->plan())->public_id, $startsAt, $activate);
    }

    private function history(Membership $m): array
    {
        return MembershipStatusHistory::query()->where('membership_id', $m->id)->orderBy('id')
            ->get()->map(fn ($h) => ($h->from_status?->value ?? 'none').'>'.$h->to_status->value)->all();
    }

    private function conflict(callable $call): ProblemException
    {
        try {
            $call();
        } catch (ProblemException $e) {
            return $e;
        }
        $this->fail('expected a ProblemException');
    }

    // --- plans: configurable durations -----------------------------------------------------------

    public function test_any_plan_duration_works_not_just_six_and_twelve_months(): void
    {
        foreach ([1, 3, 6, 12, 18, 24, 36] as $i => $months) {
            $customer = $this->customer("plan{$i}@example.test");
            $m = $this->create($this->plan($months), true, $customer);

            $this->assertEquals(Carbon::parse(self::NOW, 'UTC')->addMonthsNoOverflow($months), $m->expires_at, "{$months}-month plan");
        }
    }

    public function test_an_invalid_plan_duration_is_refused_cleanly_and_creates_nothing(): void
    {
        $bad = $this->plan(12);
        $bad->forceFill(['duration_months' => 500])->save();

        $e = $this->conflict(fn () => $this->create($bad));

        $this->assertSame('plan_misconfigured', $e->problemCode);
        $this->assertSame(0, Membership::query()->count());
        $this->assertSame(0, MembershipRenewal::query()->count());
    }

    public function test_plan_and_membership_tables_reject_impossible_data(): void
    {
        $this->expectException(QueryException::class);

        $this->plan(0); // CHECK duration_months > 0
    }

    public function test_the_database_rejects_an_end_date_that_is_not_after_the_start(): void
    {
        $this->expectException(QueryException::class);

        Membership::factory()->create(['customer_id' => $this->customer->id, 'starts_at' => now(), 'expires_at' => now()]);
    }

    // --- creation -------------------------------------------------------------------------------

    public function test_a_new_active_membership_gets_its_term_renewal_history_and_event(): void
    {
        Event::fake([MembershipActivated::class]);
        $plan = $this->plan(6, 300_000);

        $m = $this->create($plan);

        $this->assertSame(MembershipStatus::Active, $m->status);
        $this->assertEquals(now(), $m->starts_at);
        $this->assertEquals(now()->addMonthsNoOverflow(6), $m->expires_at);
        $renewal = MembershipRenewal::query()->sole();
        $this->assertSame([300_000, 'initial'], [$renewal->price_minor, $renewal->kind->value]);
        $this->assertSame(['none>active'], $this->history($m));
        Event::assertDispatched(MembershipActivated::class);
    }

    public function test_a_pending_membership_grants_nothing_and_records_no_sale(): void
    {
        Event::fake([MembershipActivated::class]);

        $m = $this->create(null, false);

        $this->assertSame(MembershipStatus::Pending, $m->status);
        $this->assertSame(0, MembershipRenewal::query()->count(), 'no purchase until activation');
        $this->assertSame(['none>pending'], $this->history($m));
        $this->assertFalse($m->isEntitled());
        Event::assertNotDispatched(MembershipActivated::class);
        $this->assertTrue(AuditLog::query()->where('action', 'membership.created')->exists());
    }

    // --- activation -----------------------------------------------------------------------------

    public function test_activation_starts_the_term_at_activation_and_records_the_purchase(): void
    {
        $plan = $this->plan(12, 500_000);
        $m = $this->create($plan, false);

        $this->travelTo(now()->addDays(3));
        $plan->forceFill(['price_minor' => 650_000])->save(); // price changed while pending
        Event::fake([MembershipActivated::class]);

        $active = app(ActivateMembership::class)($this->admin, $m);

        $this->assertSame(MembershipStatus::Active, $active->status);
        $this->assertEquals(now(), $active->starts_at, 'the term is counted from activation, not creation');
        $this->assertEquals(now()->addMonthsNoOverflow(12), $active->expires_at);
        $this->assertSame(650_000, MembershipRenewal::query()->sole()->price_minor, 'the price actually charged at activation');
        $this->assertSame(['none>pending', 'pending>active'], $this->history($m));
        $this->assertTrue(AuditLog::query()->where('action', 'membership.activated')->where('subject_public_id', $m->public_id)->exists());
        Event::assertDispatched(MembershipActivated::class);
        $this->assertTrue($active->isEntitled());
    }

    public function test_activation_keeps_a_scheduled_future_start(): void
    {
        $start = now()->addDays(10);
        $m = $this->create(null, false, null, $start);

        $active = app(ActivateMembership::class)($this->admin, $m);

        $this->assertEquals($start, $active->starts_at);
        $this->assertEquals($start->copy()->addMonthsNoOverflow(12), $active->expires_at);
        $this->assertFalse($active->isEntitled(), 'active, but the term has not begun');
    }

    public function test_only_a_pending_membership_can_be_activated_and_only_once(): void
    {
        $activate = fn (Membership $m) => $this->conflict(fn () => app(ActivateMembership::class)($this->admin, $m));

        $active = $this->create();
        $this->assertSame('invalid_status_transition', $activate($active)->problemCode);

        foreach ([MembershipStatus::Suspended, MembershipStatus::Expired, MembershipStatus::Cancelled] as $i => $status) {
            $m = Membership::factory()->create(['customer_id' => $this->customer("s{$i}@example.test")->id, 'status' => $status,
                'starts_at' => now()->subYear(), 'expires_at' => $status === MembershipStatus::Expired ? now()->subDay() : now()->addMonth()]);
            $this->assertSame('invalid_status_transition', $activate($m)->problemCode, $status->value);
        }

        $pending = $this->create(null, false, $this->customer('p@example.test'));
        app(ActivateMembership::class)($this->admin, $pending);
        $this->assertSame('invalid_status_transition', $activate($pending)->problemCode, 'a second activation is refused');
        $this->assertSame(1, MembershipRenewal::query()->where('membership_id', $pending->id)->count());
    }

    public function test_activation_checks_the_customer_and_the_plan(): void
    {
        $m = $this->create(null, false);

        $this->customer->forceFill(['status' => UserStatus::Suspended])->save();
        $this->assertSame('customer_not_active', $this->conflict(fn () => app(ActivateMembership::class)($this->admin, $m))->problemCode);

        $this->customer->forceFill(['status' => UserStatus::Active])->save();
        MembershipPlan::query()->findOrFail($m->membership_plan_id)->forceFill(['is_active' => false])->save();
        $this->assertSame('plan_not_active', $this->conflict(fn () => app(ActivateMembership::class)($this->admin, $m->fresh()))->problemCode);

        $this->assertSame(MembershipStatus::Pending, $m->fresh()->status);
        $this->assertSame(0, MembershipRenewal::query()->count());
    }

    // --- authorization ---------------------------------------------------------------------------

    public function test_only_authorised_admins_can_create_activate_or_change_status(): void
    {
        $pending = $this->create(null, false);
        $active = $this->create(null, true, $this->customer('other@example.test'));
        $payload = ['customer_id' => $this->customer->public_id, 'plan_id' => MembershipPlan::query()->findOrFail($active->membership_plan_id)->public_id];
        $endpoints = [
            ['postJson', '/api/v1/admin/memberships', $payload],
            ['postJson', "/api/v1/admin/memberships/{$pending->public_id}/activation", []],
            ['postJson', "/api/v1/admin/memberships/{$active->public_id}/renewals", []],
            ['postJson', "/api/v1/admin/memberships/{$active->public_id}/suspension", []],
            ['deleteJson', "/api/v1/admin/memberships/{$active->public_id}/suspension", []],
        ];

        // Anonymous and customer sessions: never.
        foreach ($endpoints as [$method, $url, $body]) {
            $this->{$method}($url, $body)->assertUnauthorized();
        }
        $this->actingAsCustomer($this->customer);
        foreach ($endpoints as [$method, $url, $body]) {
            $this->{$method}($url, $body)->assertUnauthorized();
        }

        // An admin without membership abilities: forbidden, and nothing changed.
        $this->actingAsAdmin($this->admin('content_manager'));
        foreach ($endpoints as [$method, $url, $body]) {
            $this->{$method}($url, $body)->assertForbidden();
        }
        $this->assertSame(MembershipStatus::Pending, $pending->fresh()->status);
        $this->assertSame(MembershipStatus::Active, $active->fresh()->status);

        // The admin role may.
        $this->actingAsAdmin($this->admin);
        $this->postJson("/api/v1/admin/memberships/{$pending->public_id}/activation")->assertOk()->assertJsonPath('data.status', 'active');
    }

    public function test_a_customer_cannot_activate_or_change_their_own_membership_by_any_route(): void
    {
        $pending = $this->create(null, false);
        $this->actingAsCustomer($this->customer);

        $this->getJson('/api/v1/me/membership')->assertOk()->assertJsonPath('data.status', 'pending');
        foreach (['patchJson', 'putJson', 'postJson', 'deleteJson'] as $method) {
            $this->{$method}('/api/v1/me/membership', ['status' => 'active'])->assertStatus(405);
        }
        $this->patchJson('/api/v1/me', ['status' => 'active', 'membership_status' => 'active', 'expires_at' => '2099-01-01'])->assertOk();
        $this->postJson("/api/v1/me/membership/{$pending->public_id}/activation")->assertNotFound();

        $this->assertSame(MembershipStatus::Pending, $pending->fresh()->status);
    }

    public function test_a_client_supplied_status_cannot_create_a_membership_in_any_other_state(): void
    {
        $plan = $this->plan();
        $this->actingAsAdmin($this->admin);

        foreach (['expired', 'suspended', 'cancelled', 'banana'] as $status) {
            $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $plan->public_id, 'status' => $status])
                ->assertUnprocessable()->assertJsonValidationErrors(['status']);
        }
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $plan->public_id, 'status' => 'pending', 'expires_at' => '2099-01-01'])
            ->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertLessThan(now()->addYears(2), Membership::query()->sole()->expires_at, 'a forged expiry is ignored');
    }

    // --- duplicate and conflict rules ------------------------------------------------------------

    public function test_a_customer_can_hold_only_one_live_membership(): void
    {
        $first = $this->create();

        foreach ([true, false] as $activate) {
            $e = $this->conflict(fn () => $this->create(null, $activate));
            $this->assertSame('already_active_membership', $e->problemCode);
        }

        // Suspended and pending also occupy the slot.
        $first->forceFill(['status' => MembershipStatus::Suspended])->save();
        $this->assertSame('already_active_membership', $this->conflict(fn () => $this->create())->problemCode);
        $first->forceFill(['status' => MembershipStatus::Pending])->save();
        $this->assertSame('already_active_membership', $this->conflict(fn () => $this->create())->problemCode);

        // Ended memberships release it.
        $first->forceFill(['status' => MembershipStatus::Cancelled])->save();
        $this->assertNotNull($this->create());
        $this->assertSame(2, Membership::query()->where('customer_id', $this->customer->id)->count());
    }

    public function test_the_database_itself_refuses_two_live_memberships(): void
    {
        $this->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Membership::factory()->create(['customer_id' => $this->customer->id, 'status' => MembershipStatus::Active]);
    }

    public function test_an_expired_membership_cannot_be_revived_over_a_newer_one(): void
    {
        $old = Membership::factory()->expired()->create(['customer_id' => $this->customer->id, 'membership_plan_id' => $this->plan()->id]);
        $newer = $this->create();

        $e = $this->conflict(fn () => app(RenewMembership::class)($this->admin, $old));

        $this->assertSame('already_active_membership', $e->problemCode);
        $this->assertSame(MembershipStatus::Expired, $old->fresh()->status);
        $this->assertSame(0, MembershipRenewal::query()->where('membership_id', $old->id)->count());
        $this->assertSame(MembershipStatus::Active, $newer->fresh()->status);
    }

    // --- expiry ----------------------------------------------------------------------------------

    public function test_the_membership_is_entitled_up_to_but_not_including_its_expiry_instant(): void
    {
        $m = $this->create($this->plan(6));
        $end = $m->expires_at->copy();

        $this->travelTo($end->copy()->subSecond());
        $this->assertTrue($m->fresh()->isEntitled(), 'one second before the end');
        $this->assertSame(MembershipStatus::Active, $m->fresh()->effectiveStatus());

        $this->travelTo($end);
        $this->assertFalse($m->fresh()->isEntitled(), 'at the exact end it is over');
        $this->assertSame(MembershipStatus::Expired, $m->fresh()->effectiveStatus(), 'effective status, even though the job has not run');
        $this->assertSame(MembershipStatus::Active, $m->fresh()->status, 'stored status untouched until the job runs');
    }

    public function test_a_membership_is_not_entitled_before_its_start_and_is_from_the_start_instant(): void
    {
        $start = now()->addDays(2);
        $m = Membership::factory()->create(['customer_id' => $this->customer->id, 'starts_at' => $start, 'expires_at' => $start->copy()->addMonths(6)]);

        $this->travelTo($start->copy()->subSecond());
        $this->assertFalse($m->fresh()->isEntitled());
        $this->travelTo($start);
        $this->assertTrue($m->fresh()->isEntitled());
    }

    public function test_the_expiry_job_expires_exactly_what_is_due_with_history_and_an_event(): void
    {
        Event::fake([MembershipExpired::class]);
        $due = $this->create($this->plan(6), true, $this->customer('due@example.test'));
        $notYet = $this->create($this->plan(12), true, $this->customer('later@example.test'));
        $pending = $this->create(null, false, $this->customer('pend@example.test'));

        // One second before the end: nothing is due.
        $this->travelTo($due->expires_at->copy()->subSecond());
        $this->assertSame(0, app(ExpireDueMemberships::class)());
        $this->assertSame(MembershipStatus::Active, $due->fresh()->status);

        // At the end instant it is due.
        $this->travelTo($due->expires_at);
        $this->assertSame(1, app(ExpireDueMemberships::class)());

        $this->assertSame(MembershipStatus::Expired, $due->fresh()->status);
        $this->assertSame(MembershipStatus::Active, $notYet->fresh()->status);
        $this->assertSame(MembershipStatus::Pending, $pending->fresh()->status, 'a pending membership has no term to expire');
        $this->assertSame(['none>active', 'active>expired'], $this->history($due));
        $this->assertNull(MembershipStatusHistory::query()->where('to_status', 'expired')->sole()->changed_by_user_id, 'a system action has no actor');
        Event::assertDispatched(MembershipExpired::class, fn ($e) => $e->membershipId === $due->id);

        // Idempotent: a second run does nothing and writes no second history row.
        $this->assertSame(0, app(ExpireDueMemberships::class)());
        $this->assertSame(['none>active', 'active>expired'], $this->history($due));
    }

    public function test_a_suspended_membership_also_expires_when_its_term_ends(): void
    {
        $m = $this->create($this->plan(6));
        app(SuspendMembership::class)->suspend($this->admin, $m, 'review');

        $this->travelTo($m->expires_at);
        $this->assertSame(1, app(ExpireDueMemberships::class)());

        $this->assertSame(MembershipStatus::Expired, $m->fresh()->status);
        $this->assertSame(['none>active', 'active>suspended', 'suspended>expired'], $this->history($m));
    }

    public function test_the_scheduled_command_expires_memberships_end_to_end(): void
    {
        $m = $this->create($this->plan(1));
        $this->travelTo($m->expires_at->copy()->addMinute());

        $this->artisan('records:expire')->expectsOutputToContain('Memberships expired')->assertSuccessful();

        $this->assertSame(MembershipStatus::Expired, $m->fresh()->status);
    }

    public function test_expiry_notifies_the_customer_in_app(): void
    {
        $m = $this->create($this->plan(1));
        $this->travelTo($m->expires_at->copy()->addMinute());

        app(ExpireDueMemberships::class)();

        $this->assertDatabaseHas('notifications', ['user_id' => $this->customer->id, 'type' => 'membership.expired']);
    }

    // --- suspension and reactivation -------------------------------------------------------------

    public function test_suspend_then_reactivate_with_history_and_audit(): void
    {
        $m = $this->create();
        $suspend = app(SuspendMembership::class);

        $suspend->suspend($this->admin, $m, 'Misuse reported');
        $this->assertFalse($m->fresh()->isEntitled(), 'benefits stop at once');
        $this->assertSame(MembershipStatus::Suspended, $m->fresh()->effectiveStatus());

        $suspend->reinstate($this->admin, $m, 'Resolved');
        $this->assertTrue($m->fresh()->isEntitled(), 'and return at once');

        $this->assertSame(['none>active', 'active>suspended', 'suspended>active'], $this->history($m));
        $this->assertSame(['membership.created', 'membership.suspended', 'membership.reinstated'], AuditLog::query()->orderBy('id')->pluck('action')->all());
        $this->assertSame($this->admin->id, MembershipStatusHistory::query()->where('to_status', 'suspended')->sole()->changed_by_user_id);
    }

    public function test_reinstating_is_refused_at_and_after_the_end_of_the_term(): void
    {
        $m = $this->create($this->plan(1));
        app(SuspendMembership::class)->suspend($this->admin, $m);

        $this->travelTo($m->expires_at->copy()->subSecond());
        $reinstated = app(SuspendMembership::class)->reinstate($this->admin, $m->fresh());
        $this->assertSame(MembershipStatus::Active, $reinstated->status, 'one second before the end it can still be lifted');

        app(SuspendMembership::class)->suspend($this->admin, $m->fresh());
        $this->travelTo($m->expires_at);
        $e = $this->conflict(fn () => app(SuspendMembership::class)->reinstate($this->admin, $m->fresh()));
        $this->assertSame('membership_term_ended', $e->problemCode, 'at the exact end the term is over');
    }

    public function test_invalid_status_moves_are_refused(): void
    {
        $suspend = app(SuspendMembership::class);
        $pending = $this->create(null, false);
        $this->assertSame('invalid_status_transition', $this->conflict(fn () => $suspend->suspend($this->admin, $pending))->problemCode);
        $this->assertSame('invalid_status_transition', $this->conflict(fn () => $suspend->reinstate($this->admin, $pending))->problemCode);

        $expired = Membership::factory()->expired()->create(['customer_id' => $this->customer('e@example.test')->id]);
        $this->assertSame('invalid_status_transition', $this->conflict(fn () => $suspend->suspend($this->admin, $expired))->problemCode);
        $this->assertSame('invalid_status_transition', $this->conflict(fn () => $suspend->reinstate($this->admin, $expired))->problemCode, 'an expired membership is renewed, not reinstated');
    }

    // --- renewal ---------------------------------------------------------------------------------

    public function test_renewing_early_extends_from_the_current_end_with_no_lost_time(): void
    {
        $m = $this->create($this->plan(6));
        $end = $m->expires_at->copy();
        $this->travelTo($end->copy()->subDays(5));

        $renewed = app(RenewMembership::class)($this->admin, $m);

        $this->assertEquals($end->copy()->addMonthsNoOverflow(6), $renewed->expires_at);
        $this->assertSame(['none>active'], $this->history($m), 'no status change, no history row');
        $this->assertEquals($end, MembershipRenewal::query()->where('kind', 'renewal')->sole()->previous_expires_at);
    }

    public function test_renewing_at_the_exact_end_and_after_it(): void
    {
        $atEnd = $this->create($this->plan(6), true, $this->customer('a@example.test'));
        $this->travelTo($atEnd->expires_at);

        $r = app(RenewMembership::class)($this->admin, $atEnd);
        $this->assertEquals(now()->addMonthsNoOverflow(6), $r->expires_at, 'at the end instant the new term starts now');
        $this->assertTrue($r->isEntitled());

        // Lapsed but not yet expired by the job: renewal still works and extends from now.
        $lapsed = Membership::factory()->create(['customer_id' => $this->customer('b@example.test')->id, 'membership_plan_id' => $this->plan(12)->id,
            'status' => MembershipStatus::Active, 'starts_at' => now()->subYear(), 'expires_at' => now()->subDay()]);
        $r2 = app(RenewMembership::class)($this->admin, $lapsed);
        $this->assertEquals(now()->addMonthsNoOverflow(12), $r2->expires_at);
        $this->assertTrue($r2->isEntitled());
    }

    public function test_renewing_an_expired_membership_reactivates_it_with_a_history_row(): void
    {
        $m = $this->create($this->plan(1));
        $this->travelTo($m->expires_at->copy()->addDays(40));
        app(ExpireDueMemberships::class)();
        $this->assertSame(MembershipStatus::Expired, $m->fresh()->status);

        $renewed = app(RenewMembership::class)($this->admin, $m);

        $this->assertSame(MembershipStatus::Active, $renewed->status);
        $this->assertEquals(now()->addMonthsNoOverflow(1), $renewed->expires_at);
        $this->assertSame(['none>active', 'active>expired', 'expired>active'], $this->history($m));
        $this->assertTrue($renewed->isEntitled());
    }

    public function test_renewal_keeps_what_was_actually_bought_even_when_plans_change_later(): void
    {
        $plan = $this->plan(6, 300_000);
        $m = $this->create($plan);
        $firstEnd = $m->expires_at->copy();

        $plan->forceFill(['price_minor' => 999_999, 'name' => 'Renamed plan'])->save();
        $upgrade = $this->plan(12, 700_000);
        app(RenewMembership::class)($this->admin, $m, $upgrade->public_id);
        $plan->forceFill(['is_active' => false])->save(); // retired later

        $rows = MembershipRenewal::query()->where('membership_id', $m->id)->orderBy('id')->get();
        $this->assertSame([300_000, 700_000], $rows->pluck('price_minor')->all(), 'each purchase keeps its own price');
        $this->assertSame([$plan->id, $upgrade->id], $rows->pluck('membership_plan_id')->all());
        $this->assertSame(['initial', 'renewal'], $rows->map(fn ($r) => $r->kind->value)->all());
        $this->assertEquals($firstEnd, $rows[1]->previous_expires_at, 'the chain of terms is preserved');
        $this->assertEquals($rows[0]->new_expires_at, $rows[1]->previous_expires_at);
        $this->assertSame($this->admin->id, $rows[1]->recorded_by_user_id);
        $this->assertTrue(MembershipPlan::query()->whereKey($plan->id)->where('is_active', false)->exists(), 'a retired plan is deactivated, never deleted');
    }

    public function test_renewal_is_all_or_nothing(): void
    {
        $m = $this->create($this->plan(6));
        $before = $m->fresh();
        $this->travelTo($m->expires_at->copy()->addDay());
        app(ExpireDueMemberships::class)();
        $expired = $m->fresh();

        // Fail on the LAST write of the renewal (the history row), after the membership and renewal rows were written.
        Event::listen('eloquent.creating: '.MembershipStatusHistory::class, static function (): never {
            throw new RuntimeException('simulated failure');
        });

        try {
            $this->assertThrows(fn () => app(RenewMembership::class)($this->admin, $expired), RuntimeException::class);
        } finally {
            Event::forget('eloquent.creating: '.MembershipStatusHistory::class);
        }

        $after = $m->fresh();
        $this->assertSame(MembershipStatus::Expired, $after->status, 'status rolled back');
        $this->assertEquals($expired->expires_at, $after->expires_at, 'expiry rolled back');
        $this->assertSame(1, MembershipRenewal::query()->where('membership_id', $m->id)->count(), 'only the original purchase remains');
        $this->assertNotNull($before);
    }

    public function test_only_active_and_expired_memberships_can_be_renewed(): void
    {
        foreach ([MembershipStatus::Suspended, MembershipStatus::Pending, MembershipStatus::Cancelled] as $i => $status) {
            $m = Membership::factory()->create(['customer_id' => $this->customer("r{$i}@example.test")->id, 'status' => $status]);
            $this->assertSame('membership_not_renewable', $this->conflict(fn () => app(RenewMembership::class)($this->admin, $m))->problemCode, $status->value);
        }
        $this->assertSame(0, MembershipRenewal::query()->count());
    }

    // --- full lifecycle trace --------------------------------------------------------------------

    public function test_every_state_change_is_traceable_with_who_and_why(): void
    {
        $m = $this->create($this->plan(1), false);
        app(ActivateMembership::class)($this->admin, $m);
        app(SuspendMembership::class)->suspend($this->admin, $m, 'Under review');
        app(SuspendMembership::class)->reinstate($this->admin, $m, 'Cleared');
        $this->travelTo($m->fresh()->expires_at);
        app(ExpireDueMemberships::class)();
        $this->travelTo(now()->addDay());
        app(RenewMembership::class)($this->admin, $m);

        $this->assertSame(
            ['none>pending', 'pending>active', 'active>suspended', 'suspended>active', 'active>expired', 'expired>active'],
            $this->history($m),
        );
        $actors = MembershipStatusHistory::query()->where('membership_id', $m->id)->orderBy('id')->pluck('changed_by_user_id')->all();
        $this->assertSame([$this->admin->id, $this->admin->id, $this->admin->id, $this->admin->id, null, $this->admin->id], $actors);
        $this->assertSame('Under review', MembershipStatusHistory::query()->where('to_status', 'suspended')->value('reason'));
        $this->assertGreaterThanOrEqual(5, AuditLog::query()->where('subject_public_id', $m->public_id)->count());
    }

    // --- verification: expired and inactive memberships never pass -------------------------------

    /** @return array{0: Membership, 1: string} the membership and its raw card token */
    private function memberWithCard(?MembershipPlan $plan = null): array
    {
        $m = $this->create($plan ?? $this->plan(6));
        $credential = CardCredentials::generate();
        MembershipCard::factory()->active()->create([
            'membership_id' => $m->id, 'credential_hash' => $credential['hash'], 'credential_hint' => $credential['hint'],
        ]);

        return [$m, $credential['token']];
    }

    private function verify(string $token): VerificationResult
    {
        return app(VerifyCardCredential::class)($token, ip: '203.0.113.7');
    }

    public function test_an_active_member_passes_verification(): void
    {
        [, $token] = $this->memberWithCard();

        $this->assertSame(VerificationResult::Valid, $this->verify($token));
    }

    public function test_an_expired_membership_never_passes_even_before_the_job_runs(): void
    {
        [$m, $token] = $this->memberWithCard();

        $this->travelTo($m->expires_at->copy()->subSecond());
        $this->assertSame(VerificationResult::Valid, $this->verify($token), 'last valid second');

        $this->travelTo($m->expires_at);
        $this->assertSame(VerificationResult::Expired, $this->verify($token), 'stored status is still active, the clock decides');
        $this->assertSame(MembershipStatus::Active, $m->fresh()->status);

        app(ExpireDueMemberships::class)();
        $this->assertSame(VerificationResult::Expired, $this->verify($token), 'and after the job');
    }

    public function test_suspended_pending_and_cancelled_memberships_never_pass(): void
    {
        [$m, $token] = $this->memberWithCard();

        foreach ([MembershipStatus::Suspended, MembershipStatus::Pending, MembershipStatus::Cancelled] as $status) {
            $m->forceFill(['status' => $status])->save();
            $this->assertSame(VerificationResult::InactiveMembership, $this->verify($token), $status->value);
        }
    }

    public function test_an_active_membership_that_has_not_started_does_not_pass(): void
    {
        [$m, $token] = $this->memberWithCard();
        $m->forceFill(['starts_at' => now()->addDay(), 'expires_at' => now()->addMonths(7)])->save();

        $this->assertSame(VerificationResult::InactiveMembership, $this->verify($token));
    }

    public function test_a_renewed_or_reinstated_member_passes_again(): void
    {
        [$m, $token] = $this->memberWithCard($this->plan(1));

        app(SuspendMembership::class)->suspend($this->admin, $m);
        $this->assertSame(VerificationResult::InactiveMembership, $this->verify($token));
        app(SuspendMembership::class)->reinstate($this->admin, $m);
        $this->assertSame(VerificationResult::Valid, $this->verify($token));

        $this->travelTo($m->fresh()->expires_at->copy()->addHour());
        app(ExpireDueMemberships::class)();
        $this->assertSame(VerificationResult::Expired, $this->verify($token));
        app(RenewMembership::class)($this->admin, $m);
        $this->assertSame(VerificationResult::Valid, $this->verify($token), 'the same card works again after renewal');
    }

    public function test_a_blocked_card_unknown_and_malformed_tokens_do_not_pass(): void
    {
        [$m, $token] = $this->memberWithCard();
        MembershipCard::query()->where('membership_id', $m->id)->update(['status' => CardStatus::Blocked->value]);

        $this->assertSame(VerificationResult::CardNotActive, $this->verify($token), 'a good membership does not rescue a blocked card');
        $this->assertSame(VerificationResult::NotFound, $this->verify(bin2hex(random_bytes(16))));
        foreach (['', 'short', str_repeat('g', 32), strtoupper($token), $token.'0', "' OR 1=1 --"] as $bad) {
            $this->assertSame(VerificationResult::Malformed, $this->verify($bad), $bad);
        }
    }

    public function test_every_attempt_is_logged_without_the_token_or_the_raw_ip(): void
    {
        [, $token] = $this->memberWithCard();

        $this->verify($token);
        $this->verify('nonsense');

        $this->assertSame(2, VerificationLog::query()->count());
        $this->assertSame(['valid', 'malformed'], VerificationLog::query()->orderBy('id')->get()->map(fn ($l) => $l->result->value)->all());
        $dump = json_encode(VerificationLog::query()->get()->toArray());
        $this->assertStringNotContainsString($token, $dump);
        $this->assertStringNotContainsString('203.0.113.7', $dump);
        $this->assertNull(VerificationLog::query()->where('result', 'malformed')->value('membership_card_id'));
    }
}
