<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Communication\Models\Notification;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Events\MembershipActivated;
use App\Modules\Membership\Events\MembershipRenewed;
use App\Modules\Membership\Events\MembershipSuspended;
use App\Modules\Membership\Listeners\NotifyCustomerOfMembershipChange;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Shared\Queue\Queues;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Concerns\CountsQueries;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class MembershipApiTest extends TestCase
{
    use CountsQueries;
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $customer;

    private MembershipPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->customer = $this->customer('member@example.test');
        $this->plan = MembershipPlan::factory()->create(['duration_months' => 12, 'price_minor' => 2_500_000]);
    }

    private function asAdmin(string $role = 'admin'): static
    {
        return $this->actingAsAdmin($this->admin($role));
    }

    private function membershipFor(User $customer, array $state = []): Membership
    {
        return Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => $this->plan->id] + $state);
    }

    // --- authorization -------------------------------------------------------------

    public function test_only_admins_holding_the_abilities_may_use_the_endpoints(): void
    {
        $membership = $this->membershipFor($this->customer);

        $this->getJson('/api/v1/admin/memberships')->assertUnauthorized();
        $this->actingAsCustomer($this->customer)->getJson('/api/v1/admin/memberships')->assertUnauthorized();

        // content_manager has no membership abilities at all.
        $this->asAdmin('content_manager');
        $this->getJson('/api/v1/admin/memberships')->assertForbidden();
        $this->getJson('/api/v1/admin/memberships/'.$membership->public_id)->assertForbidden();
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id])->assertForbidden();
        $this->postJson('/api/v1/admin/memberships/'.$membership->public_id.'/renewals')->assertForbidden();
        $this->postJson('/api/v1/admin/memberships/'.$membership->public_id.'/suspension')->assertForbidden();
        $this->deleteJson('/api/v1/admin/memberships/'.$membership->public_id.'/suspension')->assertForbidden();
    }

    // --- create --------------------------------------------------------------------

    public function test_create_records_membership_renewal_history_audit_and_event_in_one_go(): void
    {
        Event::fake([MembershipActivated::class]);
        $admin = $this->admin('admin');
        $this->actingAsAdmin($admin);

        $response = $this->postJson('/api/v1/admin/memberships', [
            'customer_id' => $this->customer->public_id,
            'plan_id' => $this->plan->public_id,
            'expires_at' => '2001-01-01', 'membership_number' => 'CRM-FORGED1', // forged
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.plan.id', $this->plan->public_id)
            ->assertJsonPath('data.customer.id', $this->customer->public_id)
            ->assertJsonPath('data.customer.email', 'member@example.test');

        $membership = Membership::query()->sole();
        $response->assertHeader('Location', route('admin.memberships.show', $membership));
        $this->assertMatchesRegularExpression('/^CRM-[0-9A-Z]{8}$/', $membership->membership_number);
        $this->assertEquals($membership->starts_at->copy()->addMonthsNoOverflow(12), $membership->expires_at);

        $renewal = MembershipRenewal::query()->sole();
        $this->assertSame(2_500_000, $renewal->price_minor, 'the price actually charged is snapshotted');
        $this->assertSame('initial', $renewal->kind->value);
        $this->assertSame($admin->id, $renewal->recorded_by_user_id);

        $history = MembershipStatusHistory::query()->sole();
        $this->assertNull($history->from_status);
        $this->assertSame(MembershipStatus::Active, $history->to_status);

        $this->assertTrue(AuditLog::query()->where('action', 'membership.created')->where('subject_public_id', $membership->public_id)->exists());
        Event::assertDispatched(MembershipActivated::class, fn ($e) => $e->membershipId === $membership->id);
    }

    public function test_create_refuses_a_second_live_membership_inactive_plan_and_non_active_customer(): void
    {
        $this->asAdmin();
        $payload = ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id];

        $this->postJson('/api/v1/admin/memberships', $payload)->assertCreated();
        $this->postJson('/api/v1/admin/memberships', $payload)->assertStatus(409)->assertJsonPath('code', 'already_active_membership');
        $this->assertSame(1, Membership::query()->count());

        $other = $this->customer('other@example.test');
        $inactive = MembershipPlan::factory()->inactive()->create();
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $other->public_id, 'plan_id' => $inactive->public_id])
            ->assertStatus(409)->assertJsonPath('code', 'plan_not_active');

        $other->forceFill(['status' => UserStatus::Suspended])->save();
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $other->public_id, 'plan_id' => $this->plan->public_id])
            ->assertStatus(409)->assertJsonPath('code', 'customer_not_active');

        $this->assertSame(1, Membership::query()->count());
        $this->assertSame(1, MembershipRenewal::query()->count());
    }

    public function test_a_customer_can_get_a_new_membership_after_the_old_one_ended(): void
    {
        $this->membershipFor($this->customer, ['status' => MembershipStatus::Cancelled]);
        $this->asAdmin();

        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id])->assertCreated();
    }

    public function test_create_validates_input(): void
    {
        $admin = $this->admin('admin');
        $this->actingAsAdmin($admin);

        $this->postJson('/api/v1/admin/memberships', [])->assertUnprocessable()->assertJsonValidationErrors(['customer_id', 'plan_id']);
        // An admin's id is not a customer's id; and numeric ids are never accepted.
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $admin->public_id, 'plan_id' => $this->plan->public_id])
            ->assertUnprocessable()->assertJsonValidationErrors(['customer_id']);
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => (string) $this->customer->id, 'plan_id' => $this->plan->public_id])
            ->assertUnprocessable()->assertJsonValidationErrors(['customer_id']);
        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id, 'starts_at' => '2001-01-01'])
            ->assertUnprocessable()->assertJsonValidationErrors(['starts_at']);

        $this->assertSame(0, Membership::query()->count());
    }

    public function test_create_is_atomic_when_a_later_step_fails(): void
    {
        $this->asAdmin();
        Event::listen('eloquent.creating: '.MembershipRenewal::class, static function (): never {
            throw new RuntimeException('simulated failure after the membership row was written');
        });

        try {
            $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id])
                ->assertStatus(500)->assertJsonPath('code', 'server_error');
        } finally {
            Event::forget('eloquent.creating: '.MembershipRenewal::class);
        }

        $this->assertSame(0, Membership::query()->count(), 'the membership insert was rolled back');
        $this->assertSame(0, MembershipStatusHistory::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
    }

    // --- renew ---------------------------------------------------------------------

    public function test_renewing_an_active_membership_extends_from_its_current_expiry(): void
    {
        Event::fake([MembershipRenewed::class]);
        $membership = $this->membershipFor($this->customer, ['expires_at' => now()->addMonths(2)]);
        $expiry = $membership->expires_at->copy();
        $this->asAdmin();

        $this->postJson('/api/v1/admin/memberships/'.$membership->public_id.'/renewals')
            ->assertOk()->assertJsonPath('data.status', 'active');

        $membership->refresh();
        $this->assertEquals($expiry->copy()->addMonthsNoOverflow(12), $membership->expires_at, 'renewing early loses no time');

        $renewal = MembershipRenewal::query()->sole();
        $this->assertSame('renewal', $renewal->kind->value);
        $this->assertSame(2_500_000, $renewal->price_minor);
        $this->assertEquals($expiry, $renewal->previous_expires_at);
        $this->assertSame(0, MembershipStatusHistory::query()->count(), 'no status change, no history row');
        $this->assertTrue(AuditLog::query()->where('action', 'membership.renewed')->exists());
        Event::assertDispatched(MembershipRenewed::class);
    }

    public function test_renewing_an_expired_membership_reactivates_it_from_now_and_can_switch_plan(): void
    {
        $membership = $this->membershipFor($this->customer, [
            'status' => MembershipStatus::Expired, 'starts_at' => now()->subMonths(13), 'expires_at' => now()->subMonth(),
        ]);
        $premium = MembershipPlan::factory()->create(['duration_months' => 6, 'price_minor' => 9_000_000]);
        $this->asAdmin();

        $this->postJson('/api/v1/admin/memberships/'.$membership->public_id.'/renewals', ['plan_id' => $premium->public_id])
            ->assertOk()->assertJsonPath('data.status', 'active')->assertJsonPath('data.plan.id', $premium->public_id);

        $membership->refresh();
        $this->assertEqualsWithDelta(now()->addMonths(6)->timestamp, $membership->expires_at->timestamp, 5);
        $this->assertSame($premium->id, $membership->membership_plan_id);
        $this->assertSame(9_000_000, MembershipRenewal::query()->sole()->price_minor);

        $history = MembershipStatusHistory::query()->sole();
        $this->assertSame(MembershipStatus::Expired, $history->from_status);
        $this->assertSame(MembershipStatus::Active, $history->to_status);
    }

    public function test_memberships_in_other_states_cannot_be_renewed(): void
    {
        $this->asAdmin();

        foreach ([MembershipStatus::Suspended, MembershipStatus::Pending, MembershipStatus::Cancelled] as $i => $status) {
            $customer = $this->customer("state{$i}@example.test");
            $membership = $this->membershipFor($customer, ['status' => $status]);

            $this->postJson('/api/v1/admin/memberships/'.$membership->public_id.'/renewals')
                ->assertStatus(409)->assertJsonPath('code', 'membership_not_renewable');
        }

        $this->assertSame(0, MembershipRenewal::query()->count());
    }

    public function test_renewal_refuses_an_inactive_plan_and_unknown_plan(): void
    {
        $membership = $this->membershipFor($this->customer);
        $inactive = MembershipPlan::factory()->inactive()->create();
        $this->asAdmin();
        $url = '/api/v1/admin/memberships/'.$membership->public_id.'/renewals';

        $this->postJson($url, ['plan_id' => $inactive->public_id])->assertStatus(409)->assertJsonPath('code', 'plan_not_active');
        $this->postJson($url, ['plan_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'])->assertUnprocessable()->assertJsonValidationErrors(['plan_id']);
    }

    // --- suspend / reinstate ---------------------------------------------------------

    public function test_suspend_and_reinstate_with_history_audit_and_event(): void
    {
        Event::fake([MembershipSuspended::class]);
        $membership = $this->membershipFor($this->customer);
        $this->asAdmin();
        $url = '/api/v1/admin/memberships/'.$membership->public_id.'/suspension';

        $this->postJson($url, ['reason' => 'Misuse reported'])->assertOk()->assertJsonPath('data.status', 'suspended');
        $this->assertSame(MembershipStatus::Suspended, $membership->refresh()->status);
        Event::assertDispatched(MembershipSuspended::class);

        $this->postJson($url)->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition'); // already suspended

        $this->deleteJson($url, ['reason' => 'Resolved'])->assertOk()->assertJsonPath('data.status', 'active');

        $history = MembershipStatusHistory::query()->orderBy('id')->get();
        $this->assertSame(['suspended', 'active'], $history->map(fn ($h) => $h->to_status->value)->all());
        $this->assertSame('Misuse reported', $history[0]->reason);
        $this->assertSame(['membership.suspended', 'membership.reinstated'], AuditLog::query()->orderBy('id')->pluck('action')->all());
    }

    public function test_reinstating_a_non_suspended_or_ended_membership_is_refused(): void
    {
        $active = $this->membershipFor($this->customer);
        $ended = $this->membershipFor($this->customer('ended@example.test'), [
            'status' => MembershipStatus::Suspended, 'starts_at' => now()->subYear(), 'expires_at' => now()->subDay(),
        ]);
        $expired = $this->membershipFor($this->customer('expired@example.test'), [
            'status' => MembershipStatus::Expired, 'starts_at' => now()->subYear(), 'expires_at' => now()->subDay(),
        ]);
        $this->asAdmin();

        $this->deleteJson('/api/v1/admin/memberships/'.$active->public_id.'/suspension')->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->deleteJson('/api/v1/admin/memberships/'.$ended->public_id.'/suspension')->assertStatus(409)->assertJsonPath('code', 'membership_term_ended');
        $this->deleteJson('/api/v1/admin/memberships/'.$expired->public_id.'/suspension')->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->postJson('/api/v1/admin/memberships/'.$expired->public_id.'/suspension')->assertStatus(409);
    }

    // --- read ------------------------------------------------------------------------

    public function test_show_includes_history_and_renewals_but_no_internal_data(): void
    {
        $this->asAdmin();
        $id = $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id])->json('data.id');
        $this->postJson("/api/v1/admin/memberships/{$id}/suspension", ['reason' => 'x'])->assertOk();

        $response = $this->getJson("/api/v1/admin/memberships/{$id}")->assertOk()
            ->assertJsonCount(2, 'data.history')
            ->assertJsonCount(1, 'data.renewals')
            ->assertJsonPath('data.history.0.to', 'suspended') // newest first
            ->assertJsonPath('data.renewals.0.price.amount', 2_500_000)
            ->assertJsonPath('data.renewals.0.price.currency', 'LKR');

        $body = (string) $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/"(id|customer_id|membership_id|membership_plan_id)":\s*\d+/', $body);
        foreach (['password', 'remember_token', 'date_of_birth', 'recorded_by'] as $secret) {
            $this->assertStringNotContainsString($secret, $body);
        }

        $this->getJson('/api/v1/admin/memberships/01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertNotFound()->assertJsonPath('code', 'not_found');
    }

    public function test_list_pagination_filters_and_search(): void
    {
        $gold = MembershipPlan::factory()->create(['code' => 'gold']);
        $a = $this->membershipFor($this->customer, ['expires_at' => now()->addDays(10)]);
        $b = Membership::factory()->suspended()->create(['customer_id' => $this->customer('bob@example.test')->id, 'membership_plan_id' => $gold->id]);
        $c = Membership::factory()->expired()->create(['customer_id' => $this->customer('carol@example.test')->id, 'membership_plan_id' => $gold->id]);
        $this->asAdmin();

        $ids = static fn ($r): array => array_column($r->json('data'), 'id');
        $sorted = static function (array $x): array {
            sort($x);

            return $x;
        };

        $this->getJson('/api/v1/admin/memberships?per_page=2')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2);
        $this->assertSame([$b->public_id], $ids($this->getJson('/api/v1/admin/memberships?status=suspended')));
        $this->assertSame($sorted([$b->public_id, $c->public_id]), $sorted($ids($this->getJson('/api/v1/admin/memberships?plan='.$gold->public_id))));
        $this->assertSame([$a->public_id], $ids($this->getJson('/api/v1/admin/memberships?q=member@')));
        $this->assertSame([$c->public_id], $ids($this->getJson('/api/v1/admin/memberships?q=CAROL')));
        $this->assertSame([$b->public_id], $ids($this->getJson('/api/v1/admin/memberships?q='.substr($b->membership_number, 0, 7))));
        $this->assertSame([$c->public_id], $ids($this->getJson('/api/v1/admin/memberships?expires_before='.now()->toDateString())));
        $this->assertSame([], $ids($this->getJson('/api/v1/admin/memberships?q=%25%25')));

        $this->getJson('/api/v1/admin/memberships?status=bogus')->assertUnprocessable();
        $this->getJson('/api/v1/admin/memberships?sort=customer_id')->assertUnprocessable();
        $this->getJson('/api/v1/admin/memberships?expires_before=tomorrow-ish')->assertUnprocessable();
        $this->getJson('/api/v1/admin/memberships?per_page=1000')->assertUnprocessable();
    }

    public function test_listing_does_not_run_per_row_queries(): void
    {
        $this->asAdmin();
        $this->getJson('/api/v1/admin/memberships')->assertOk(); // warm-up

        Membership::factory()->count(3)->create();
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/memberships')->assertOk());
        Membership::factory()->count(20)->create();
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/memberships')->assertOk());

        $this->assertSame($small, $large);
    }

    // --- events and queue --------------------------------------------------------------

    public function test_the_customer_is_notified_through_the_notifications_queue(): void
    {
        Queue::fake();
        $this->asAdmin();

        $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id])->assertCreated();

        Queue::assertPushedOn(Queues::NOTIFICATIONS, CallQueuedListener::class, static fn (CallQueuedListener $job): bool => $job->class === NotifyCustomerOfMembershipChange::class
            && $job->tries === 3);
    }

    public function test_listener_writes_an_in_app_notification_for_each_change(): void
    {
        $this->asAdmin();
        $id = $this->postJson('/api/v1/admin/memberships', ['customer_id' => $this->customer->public_id, 'plan_id' => $this->plan->public_id])->json('data.id');
        $this->postJson("/api/v1/admin/memberships/{$id}/renewals")->assertOk();
        $this->postJson("/api/v1/admin/memberships/{$id}/suspension")->assertOk();

        $types = Notification::query()->where('user_id', $this->customer->id)->orderBy('id')->pluck('type')->all();
        $this->assertSame(['membership.activated', 'membership.renewed', 'membership.suspended'], $types);
        $this->assertSame('in_app', Notification::query()->first()->channel->value);
    }

    // --- public plans ------------------------------------------------------------------

    public function test_public_plans_list_only_active_plans_with_money_in_minor_units(): void
    {
        MembershipPlan::factory()->inactive()->create(['code' => 'retired']);

        $response = $this->getJson('/api/v1/public/membership-plans')->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.price', ['amount' => 2_500_000, 'currency' => 'LKR']);

        $this->assertNull($response->headers->get('Set-Cookie'), 'a public endpoint starts no session');
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('retired', (string) $response->getContent());
    }
}
