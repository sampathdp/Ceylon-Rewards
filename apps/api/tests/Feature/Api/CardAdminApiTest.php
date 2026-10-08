<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CountsQueries;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Physical card lifecycle for staff: issue, block, lose, replace, and what the verification page sees. */
class CardAdminApiTest extends TestCase
{
    use CountsQueries;
    use InteractsWithSecurity;
    use RefreshDatabase;

    private Membership $membership;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->customer = $this->customer('holder@example.test');
        $this->customer->customerProfile->update(['first_name' => 'Kamal', 'last_name' => 'Silva']);
        $this->membership = Membership::factory()->create(['customer_id' => $this->customer->id]);
    }

    private function asAdmin(string $role = 'admin'): static
    {
        return $this->actingAsAdmin($this->admin($role));
    }

    private function issue(): TestResponse
    {
        return $this->postJson("/api/v1/admin/memberships/{$this->membership->public_id}/cards");
    }

    private function tokenFrom(TestResponse $response): string
    {
        preg_match('/#([0-9a-f]{32})$/', (string) $response->json('verification.qr_url'), $m);

        return $m[1];
    }

    private function verdict(string $token, ?string $ip = null): string
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->withServerVariables(['REMOTE_ADDR' => $ip ?? '203.0.113.'.random_int(1, 250)])
            ->postJson('/api/v1/verify', ['token' => $token])->json('data.result');
    }

    // --- authorization -------------------------------------------------------------------------------

    public function test_card_endpoints_require_the_right_abilities(): void
    {
        $card = MembershipCard::factory()->physical()->active()->create(['membership_id' => $this->membership->id]);
        $calls = [
            ['getJson', '/api/v1/admin/cards'], ['getJson', "/api/v1/admin/cards/{$card->public_id}"],
            ['postJson', "/api/v1/admin/memberships/{$this->membership->public_id}/cards"],
            ['postJson', "/api/v1/admin/cards/{$card->public_id}/replacement"],
            ['postJson', "/api/v1/admin/cards/{$card->public_id}/block"], ['deleteJson', "/api/v1/admin/cards/{$card->public_id}/block"],
            ['postJson', "/api/v1/admin/cards/{$card->public_id}/lost"],
        ];

        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized();
        }
        $this->actingAsCustomer($this->customer);
        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized();
        }

        $this->asAdmin('content_manager'); // no card abilities
        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertForbidden();
        }
        $this->assertSame(CardStatus::Active, $card->fresh()->status);
        $this->assertSame(1, MembershipCard::query()->count());
    }

    // --- issue ---------------------------------------------------------------------------------------

    public function test_issuing_a_physical_card_returns_the_addresses_once_and_stores_only_a_hash(): void
    {
        $this->asAdmin();

        $response = $this->issue()->assertCreated()
            ->assertJsonPath('data.kind', 'physical')->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.membership.membership_number', $this->membership->membership_number);

        $token = $this->tokenFrom($response);
        $web = rtrim((string) config('api.frontends.web'), '/');
        $response->assertJsonPath('verification.qr_url', "{$web}/verify#{$token}")->assertJsonPath('verification.nfc_url', "{$web}/verify?via=nfc#{$token}");

        $card = MembershipCard::query()->sole();
        $this->assertSame(hash('sha256', $token), $card->credential_hash);
        $this->assertTrue(CardCredentials::isValidCardNumber($card->card_number));
        $this->assertSame('active', $this->verdict($token));

        // The token is gone for good: no endpoint can show it again.
        $show = (string) $this->asAdmin()->getJson("/api/v1/admin/cards/{$card->public_id}")->assertOk()->getContent();
        $this->assertStringNotContainsString($token, $show);
        $this->assertStringNotContainsString($card->credential_hash, $show);
        $this->assertStringNotContainsString('holder@example.test', $show);
        $this->assertStringContainsString('Kamal Silva', $show); // staff see who holds the card, nothing more

        $this->assertTrue(MembershipCardEvent::query()->where('event', CardEventType::Issued)->where('membership_card_id', $card->id)->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'card.issued')->exists());
        $this->assertStringNotContainsString($token, (string) json_encode(AuditLog::query()->get()->toArray()));
    }

    public function test_only_one_active_physical_card_and_never_for_a_cancelled_membership(): void
    {
        $this->asAdmin();
        $this->issue()->assertCreated();

        $this->issue()->assertStatus(409)->assertJsonPath('code', 'card_already_active');
        $this->assertSame(1, MembershipCard::query()->count());

        $this->membership->forceFill(['status' => MembershipStatus::Cancelled])->save();
        MembershipCard::query()->update(['status' => 'blocked']);
        $this->issue()->assertStatus(409)->assertJsonPath('code', 'membership_cancelled');
    }

    public function test_a_physical_and_a_digital_card_work_side_by_side_without_affecting_each_other(): void
    {
        $physical = $this->tokenFrom($this->asAdmin()->issue()->assertCreated());

        $this->actingAsCustomer($this->customer);
        $qr = $this->postJson('/api/v1/me/card/qr')->assertOk()->json('data.qr_payload');
        $digital = substr($qr, strpos($qr, '#') + 1);

        $this->assertSame(['digital', 'physical'], MembershipCard::query()->orderBy('kind')->pluck('kind')->map(fn ($k) => $k->value)->all());
        $this->assertSame('active', $this->verdict($physical), 'showing the digital QR did not kill the printed card');
        $this->assertSame('active', $this->verdict($digital));

        $this->actingAsCustomer($this->customer);
        $newer = substr($this->postJson('/api/v1/me/card/qr')->json('data.qr_payload'), -32);
        $this->assertSame('invalid', $this->verdict($digital), 'the old digital QR is retired: its secret no longer matches anything');
        $this->assertSame('active', $this->verdict($newer));
        $this->assertSame('active', $this->verdict($physical), 'the printed card is untouched');
    }

    // --- block / unblock / lost ----------------------------------------------------------------------

    public function test_blocking_takes_effect_on_the_next_scan_and_unblocking_restores_it(): void
    {
        $token = $this->tokenFrom($this->asAdmin()->issue());
        $card = MembershipCard::query()->sole();

        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/block", ['reason' => 'Reported stolen'])->assertOk()->assertJsonPath('data.status', 'blocked');
        $this->assertSame('card_invalid', $this->verdict($token));

        $this->asAdmin()->deleteJson("/api/v1/admin/cards/{$card->public_id}/block", ['reason' => 'Found'])->assertOk()->assertJsonPath('data.status', 'active');
        $this->assertSame('active', $this->verdict($token));

        $this->assertSame(['issued', 'blocked', 'unblocked'], MembershipCardEvent::query()->where('membership_card_id', $card->id)->orderBy('id')->get()->map(fn ($e) => $e->event->value)->all());
        $this->assertSame('Reported stolen', MembershipCardEvent::query()->where('event', CardEventType::Blocked)->value('reason'));
        $this->assertSame(['card.issued', 'card.blocked', 'card.unblocked'], AuditLog::query()->orderBy('id')->pluck('action')->all());
    }

    public function test_a_lost_card_stays_dead_and_cannot_be_unblocked(): void
    {
        $token = $this->tokenFrom($this->asAdmin()->issue());
        $card = MembershipCard::query()->sole();

        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/lost")->assertOk()->assertJsonPath('data.status', 'lost');
        $this->assertSame('card_invalid', $this->verdict($token));

        $this->asAdmin()->deleteJson("/api/v1/admin/cards/{$card->public_id}/block")->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/block")->assertStatus(409);
        $this->assertSame(CardStatus::Lost, $card->fresh()->status);
    }

    public function test_status_moves_that_make_no_sense_are_refused(): void
    {
        $this->asAdmin();
        $card = MembershipCard::factory()->physical()->active()->create(['membership_id' => $this->membership->id]);

        $this->deleteJson("/api/v1/admin/cards/{$card->public_id}/block")->assertStatus(409); // not blocked
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/block")->assertOk();
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/block")->assertStatus(409); // already blocked
        $this->postJson('/api/v1/admin/cards/01ARZ3NDEKTSV4RRFFQ69G5FAV/block')->assertNotFound();
    }

    // --- replace -------------------------------------------------------------------------------------

    public function test_replacing_retires_the_old_secret_and_activates_a_new_one_atomically(): void
    {
        $old = $this->tokenFrom($this->asAdmin()->issue());
        $oldCard = MembershipCard::query()->sole();

        $response = $this->asAdmin()->postJson("/api/v1/admin/cards/{$oldCard->public_id}/replacement", ['reason' => 'Damaged'])
            ->assertCreated()->assertJsonPath('data.status', 'active')->assertJsonPath('data.kind', 'physical');
        $new = $this->tokenFrom($response);

        $oldCard->refresh();
        $newCard = MembershipCard::query()->where('id', '!=', $oldCard->id)->sole();
        $this->assertSame(CardStatus::Replaced, $oldCard->status);
        $this->assertSame($newCard->id, $oldCard->replaced_by_card_id);
        $this->assertSame(CardStatus::Active, $newCard->status);
        $this->assertNotSame($oldCard->card_number, $newCard->card_number);
        $this->assertNotSame($oldCard->credential_hash, $newCard->credential_hash);

        $this->assertSame('card_invalid', $this->verdict($old), 'the replaced card never works again');
        $this->assertSame('active', $this->verdict($new));

        $this->assertTrue(MembershipCardEvent::query()->where('event', CardEventType::Replaced)->where('related_card_id', $newCard->id)->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'card.replaced')->exists());
        $this->assertStringNotContainsString($new, (string) json_encode(AuditLog::query()->get()->toArray()));
    }

    public function test_a_blocked_or_lost_card_can_be_replaced_but_a_replaced_one_cannot_be_touched_again(): void
    {
        $this->tokenFrom($this->asAdmin()->issue());
        $card = MembershipCard::query()->sole();
        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/lost")->assertOk();

        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/replacement")->assertCreated();
        $this->assertSame(CardStatus::Replaced, $card->fresh()->status);

        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/replacement")->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/block")->assertStatus(409);
        $this->asAdmin()->postJson("/api/v1/admin/cards/{$card->public_id}/lost")->assertStatus(409);
        $this->asAdmin()->deleteJson("/api/v1/admin/cards/{$card->public_id}/block")->assertStatus(409);
        $this->assertSame(1, MembershipCard::query()->where('status', 'active')->where('kind', 'physical')->count());
    }

    public function test_digital_cards_are_not_replaced_by_staff_but_can_be_blocked(): void
    {
        $this->actingAsCustomer($this->customer)->postJson('/api/v1/me/card/qr')->assertOk();
        $digital = MembershipCard::query()->where('kind', CardKind::Digital->value)->sole();

        $this->asAdmin()->postJson("/api/v1/admin/cards/{$digital->public_id}/replacement")->assertStatus(409)->assertJsonPath('code', 'card_kind_not_replaceable');

        $this->postJson("/api/v1/admin/cards/{$digital->public_id}/block")->assertOk();
        $this->actingAsCustomer($this->customer);
        $this->getJson('/api/v1/me/card')->assertJsonPath('data.qr_available', false);
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'card_not_active');
    }

    public function test_replacement_is_all_or_nothing(): void
    {
        $this->asAdmin();
        $card = MembershipCard::factory()->physical()->active()->create(['membership_id' => $this->membership->id]);
        $hash = $card->credential_hash;
        Event::listen('eloquent.creating: '.MembershipCardEvent::class, static function (): never {
            throw new \RuntimeException('simulated failure');
        });

        try {
            $this->postJson("/api/v1/admin/cards/{$card->public_id}/replacement")->assertStatus(500);
        } finally {
            Event::forget('eloquent.creating: '.MembershipCardEvent::class);
        }

        $this->assertSame(CardStatus::Active, $card->fresh()->status, 'the old card is still the working one');
        $this->assertSame($hash, $card->fresh()->credential_hash);
        $this->assertSame(1, MembershipCard::query()->count(), 'no half-created successor');
    }

    // --- list ----------------------------------------------------------------------------------------

    public function test_card_list_filters_and_exposes_no_private_customer_data(): void
    {
        $other = Membership::factory()->create(['customer_id' => $this->customer('b@example.test')->id]);
        $a = MembershipCard::factory()->physical()->active()->create(['membership_id' => $this->membership->id]);
        $b = MembershipCard::factory()->create(['membership_id' => $other->id]); // digital, pending
        $this->asAdmin();

        $ids = static fn (TestResponse $r): array => array_column($r->json('data'), 'id');

        $this->assertEqualsCanonicalizing([$a->public_id, $b->public_id], $ids($this->getJson('/api/v1/admin/cards')->assertOk()));
        $this->assertSame([$a->public_id], $ids($this->getJson('/api/v1/admin/cards?kind=physical')));
        $this->assertSame([$b->public_id], $ids($this->getJson('/api/v1/admin/cards?status=pending')));
        $this->assertSame([$a->public_id], $ids($this->getJson('/api/v1/admin/cards?q='.substr($a->card_number, 0, 8))));
        $this->getJson('/api/v1/admin/cards?status=hacked')->assertUnprocessable();
        $this->assertSame([$a->public_id], $ids($this->getJson('/api/v1/admin/cards?q=Kamal'))); // by holder name
        $this->getJson('/api/v1/admin/cards?q=%25%25%25%25')->assertUnprocessable();

        $body = (string) $this->getJson('/api/v1/admin/cards')->getContent();
        foreach (['holder@example.test', 'credential_hash', 'password'] as $private) {
            $this->assertStringNotContainsString($private, $body);
        }
        $this->assertDoesNotMatchRegularExpression('/"(id|membership_id)":\s*\d+/', $body);
    }

    public function test_card_list_does_not_run_per_row_queries(): void
    {
        $this->asAdmin();
        $this->getJson('/api/v1/admin/cards')->assertOk(); // warm-up
        MembershipCard::factory()->count(2)->state(fn () => ['membership_id' => Membership::factory()->create()->id])->create();
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/cards')->assertOk());
        MembershipCard::factory()->count(15)->state(fn () => ['membership_id' => Membership::factory()->create()->id])->create();
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/cards')->assertOk());

        $this->assertSame($small, $large);
    }
}
