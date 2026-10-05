<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Enums\RenewalKind;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Membership\Models\MembershipRenewal;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Partners\Models\Partner;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use Tests\Concerns\AssertsDatabaseRules;
use Tests\TestCase;

class MembershipAndCardTest extends TestCase
{
    use AssertsDatabaseRules;
    use RefreshDatabase;

    public function test_membership_references_customer_and_plan_without_copying_them(): void
    {
        $membership = Membership::factory()->create();

        $this->assertInstanceOf(CustomerProfile::class, $membership->customer);
        $this->assertInstanceOf(MembershipPlan::class, $membership->plan);
        $this->assertSame($membership->customer->user_id, $membership->customer_id);

        foreach (['plan_name', 'price_minor', 'currency', 'customer_name', 'first_name', 'email'] as $duplicated) {
            $this->assertFalse(Schema::hasColumn('memberships', $duplicated), "memberships must not duplicate {$duplicated}");
        }
    }

    public function test_a_customer_can_have_only_one_live_membership(): void
    {
        $customer = CustomerProfile::factory()->create();
        Membership::factory()->create(['customer_id' => $customer->user_id]);

        foreach ([MembershipStatus::Active, MembershipStatus::Pending, MembershipStatus::Suspended] as $status) {
            $this->assertDatabaseRejects(
                fn () => Membership::factory()->create(['customer_id' => $customer->user_id, 'status' => $status]),
                "second live membership ({$status->value})",
            );
        }
    }

    public function test_a_new_membership_is_allowed_once_the_previous_one_ended(): void
    {
        $customer = CustomerProfile::factory()->create();
        Membership::factory()->expired()->create(['customer_id' => $customer->user_id]);
        Membership::factory()->create(['customer_id' => $customer->user_id, 'status' => MembershipStatus::Cancelled]);

        $current = Membership::factory()->create(['customer_id' => $customer->user_id]);

        $this->assertCount(3, $customer->memberships);
        $this->assertSame([$current->id], Membership::query()->live()->where('customer_id', $customer->user_id)->pluck('id')->all());
    }

    public function test_membership_dates_and_number_are_validated_by_the_database(): void
    {
        $this->assertDatabaseRejects(fn () => Membership::factory()->create(['starts_at' => now(), 'expires_at' => now()->subDay()]), 'expiry before start');

        $first = Membership::factory()->create();
        $this->assertDatabaseRejects(fn () => Membership::factory()->create(['membership_number' => $first->membership_number]), 'duplicate number');
    }

    public function test_entitled_scope_does_not_trust_status_alone(): void
    {
        $valid = Membership::factory()->create();
        Membership::factory()->lapsed()->create();   // status active, term over
        Membership::factory()->suspended()->create();

        $this->assertSame([$valid->id], Membership::query()->entitled()->pluck('id')->all());
    }

    public function test_plans_and_customers_cannot_be_deleted_while_memberships_reference_them(): void
    {
        $membership = Membership::factory()->create();

        $this->assertDatabaseRejects(fn () => $membership->plan->delete(), 'plan in use');
        $this->assertDatabaseRejects(fn () => $membership->customer->delete(), 'customer with membership');
    }

    public function test_status_history_and_renewals_are_append_only_and_tied_to_the_membership(): void
    {
        $membership = Membership::factory()->pending()->create();

        $history = MembershipStatusHistory::create([
            'membership_id' => $membership->id, 'from_status' => null, 'to_status' => MembershipStatus::Pending, 'reason' => 'signup',
        ]);
        MembershipStatusHistory::create([
            'membership_id' => $membership->id, 'from_status' => MembershipStatus::Pending, 'to_status' => MembershipStatus::Active,
        ]);
        $renewal = MembershipRenewal::create([
            'membership_id' => $membership->id, 'membership_plan_id' => $membership->membership_plan_id, 'kind' => RenewalKind::Initial,
            'price_minor' => 1_000_000, 'currency' => 'LKR', 'previous_expires_at' => null,
            'new_expires_at' => $membership->expires_at, 'purchased_at' => now(),
        ]);

        $this->assertCount(2, $membership->statusHistory);
        $this->assertSame(MembershipStatus::Pending, $membership->statusHistory->first()->to_status);
        $this->assertCount(1, $membership->renewals);

        $this->assertThrows(fn () => $history->update(['reason' => 'tampered']), LogicException::class);
        $this->assertThrows(fn () => $history->delete(), LogicException::class);
        $this->assertThrows(fn () => $renewal->update(['price_minor' => 1]), LogicException::class);
        $this->assertDatabaseRejects(fn () => $membership->forceDelete(), 'history keeps the membership alive');
    }

    public function test_renewal_price_is_a_snapshot_that_survives_plan_price_changes(): void
    {
        $membership = Membership::factory()->create();
        $plan = $membership->plan;
        $renewal = MembershipRenewal::create([
            'membership_id' => $membership->id, 'membership_plan_id' => $plan->id, 'kind' => RenewalKind::Initial,
            'price_minor' => $plan->price_minor, 'currency' => $plan->currency, 'new_expires_at' => $membership->expires_at, 'purchased_at' => now(),
        ]);

        $plan->update(['price_minor' => 9_999_999]);

        $this->assertSame(1_500_000, $renewal->fresh()->price_minor);
        $this->assertDatabaseRejects(fn () => MembershipRenewal::create([
            'membership_id' => $membership->id, 'membership_plan_id' => $plan->id, 'kind' => RenewalKind::Renewal,
            'price_minor' => 1, 'currency' => 'LKR', 'previous_expires_at' => now()->addYear(), 'new_expires_at' => now(), 'purchased_at' => now(),
        ]), 'renewal that does not extend the term');
    }

    public function test_card_identifiers_are_unique_and_hold_no_personal_data(): void
    {
        $card = MembershipCard::factory()->create();

        $this->assertDatabaseRejects(fn () => MembershipCard::factory()->create(['card_number' => $card->card_number]), 'card number');
        $this->assertDatabaseRejects(fn () => MembershipCard::factory()->create(['credential_hash' => $card->credential_hash]), 'credential hash');

        foreach (['token', 'credential', 'email', 'phone', 'customer_name', 'password'] as $leaky) {
            $this->assertFalse(Schema::hasColumn('membership_cards', $leaky), "membership_cards must not have {$leaky}");
        }
        $this->assertArrayNotHasKey('credential_hash', $card->toArray(), 'hash must not be serialised');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $card->credential_hash);
    }

    public function test_a_membership_has_at_most_one_active_card(): void
    {
        $membership = Membership::factory()->create();
        MembershipCard::factory()->active()->create(['membership_id' => $membership->id]);

        MembershipCard::factory()->create(['membership_id' => $membership->id]); // a pending replacement may exist
        $this->assertDatabaseRejects(fn () => MembershipCard::factory()->active()->create(['membership_id' => $membership->id]), 'second active card');
        $this->assertDatabaseRejects(fn () => DB::table('membership_cards')->where('membership_id', $membership->id)->where('status', 'pending')->update(['status' => 'active']));
    }

    public function test_replacing_a_lost_card_keeps_the_membership_and_the_history(): void
    {
        $membership = Membership::factory()->create();
        $old = MembershipCard::factory()->active()->create(['membership_id' => $membership->id]);
        $new = MembershipCard::factory()->create(['membership_id' => $membership->id]);

        DB::transaction(function () use ($old, $new): void {
            $old->forceFill(['status' => CardStatus::Replaced, 'replaced_by_card_id' => $new->id])->save();
            $new->forceFill(['status' => CardStatus::Active, 'activated_at' => now()])->save();
            MembershipCardEvent::create(['membership_card_id' => $old->id, 'event' => CardEventType::MarkedLost, 'from_status' => CardStatus::Active, 'to_status' => CardStatus::Lost]);
            MembershipCardEvent::create(['membership_card_id' => $old->id, 'event' => CardEventType::Replaced, 'from_status' => CardStatus::Lost, 'to_status' => CardStatus::Replaced, 'related_card_id' => $new->id]);
        });

        $membership->refresh();
        $this->assertSame(MembershipStatus::Active, $membership->status);
        $this->assertCount(2, $membership->cards);
        $this->assertSame($new->id, $old->fresh()->replacedBy->id);
        $this->assertSame($old->id, $new->fresh()->replaces->id);
        $this->assertCount(2, $old->events);
        $this->assertDatabaseRejects(fn () => $old->forceDelete(), 'a card with history cannot be deleted');
    }

    public function test_replaced_status_and_replacement_link_must_agree(): void
    {
        $membership = Membership::factory()->create();
        $replacement = MembershipCard::factory()->create(['membership_id' => $membership->id]);

        $this->assertDatabaseRejects(fn () => MembershipCard::factory()->create(['membership_id' => $membership->id, 'status' => CardStatus::Replaced]), 'replaced without a link');
        $this->assertDatabaseRejects(fn () => MembershipCard::factory()->lost()->create(['membership_id' => $membership->id, 'replaced_by_card_id' => $replacement->id]), 'link without replaced status');
    }

    public function test_blocking_a_card_does_not_touch_the_membership_and_blocked_cards_can_be_reissued(): void
    {
        $membership = Membership::factory()->create();
        $card = MembershipCard::factory()->active()->create(['membership_id' => $membership->id]);

        $card->forceFill(['status' => CardStatus::Blocked])->save();
        $this->assertSame(MembershipStatus::Active, $membership->fresh()->status);

        $fresh = MembershipCard::factory()->active()->create(['membership_id' => $membership->id]);
        $this->assertSame(CardStatus::Active, $fresh->status);
    }

    public function test_verification_logs_keep_unknown_tokens_anonymous_and_protect_the_card(): void
    {
        $partner = Partner::factory()->create();
        $card = MembershipCard::factory()->active()->create();

        VerificationLog::factory()->create(['membership_card_id' => $card->id, 'partner_id' => $partner->id]);
        $unknown = VerificationLog::factory()->notFound()->create();

        $this->assertNull($unknown->membership_card_id);
        $this->assertSame(VerificationResult::NotFound, $unknown->result);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $unknown->ip_hash);
        foreach (['token', 'credential', 'ip', 'user_agent'] as $col) {
            $this->assertFalse(Schema::hasColumn('verification_logs', $col));
        }

        $this->assertDatabaseRejects(fn () => $card->forceDelete(), 'card with verification history');
        $this->assertDatabaseRejects(fn () => $partner->forceDelete(), 'partner with verification history');
        $this->assertThrows(fn () => $unknown->delete(), LogicException::class);
    }

    public function test_status_vocabulary_is_enforced(): void
    {
        $this->assertDatabaseRejects(fn () => DB::table('membership_cards')->insert([
            'public_id' => (string) Str::ulid(), 'membership_id' => Membership::factory()->create()->id,
            'card_number' => '9900000000000001', 'credential_hash' => str_repeat('a', 64), 'credential_hint' => 'aaaa',
            'status' => 'ACTIVE-ISH', 'issued_at' => now(),
        ]), 'unknown card status');
    }
}
