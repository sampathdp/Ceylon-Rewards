<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Cards\Actions\GenerateCardBatch;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\CardAssignment;
use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Manufactured batches: generate, export once, assign, unassign, replace from stock, and what a scan shows. */
class CardBatchApiTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $customer;

    private Membership $membership;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->customer = $this->customer('holder@example.test');
        $this->customer->customerProfile->update(['first_name' => 'Kamal', 'last_name' => 'Silva']);
        $this->membership = Membership::factory()->create(['customer_id' => $this->customer->id]);
    }

    private ?User $signedInAdmin = null;

    private function asAdmin(string $role = 'admin'): static
    {
        $this->signedInAdmin = $this->admin($role);

        return $this->actingAsAdmin($this->signedInAdmin);
    }

    /** @return array{0: TestResponse, 1: string} the create response and the export ticket */
    private function generate(int $quantity = 3): array
    {
        $response = $this->postJson('/api/v1/admin/card-batches', ['quantity' => $quantity, 'manufacturer' => 'Test Factory'])->assertCreated();

        return [$response, (string) $response->json('export_ticket')];
    }

    /** @return array<string, string> card number => token, parsed from the downloaded CSV */
    private function download(string $batchId, string $ticket): array
    {
        $csv = $this->postJson("/api/v1/admin/card-batches/{$batchId}/export", ['ticket' => $ticket])->assertOk()->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", trim($csv))));
        array_shift($rows);

        $tokens = [];
        foreach ($rows as [$number, $url]) {
            preg_match('/#([0-9a-f]{32})$/', $url, $m);
            $tokens[$number] = $m[1];
        }

        return $tokens;
    }

    private function verdict(string $token): string
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $result = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.'.random_int(1, 250)])
            ->postJson('/api/v1/verify', ['token' => $token])->json('data.result');

        // The public scan ran without a session; restore the admin so the test can keep acting.
        if ($this->signedInAdmin !== null) {
            $this->actingAsAdmin($this->signedInAdmin);
        }

        return $result;
    }

    // --- generation ----------------------------------------------------------------------------------

    public function test_a_batch_creates_unassigned_cards_with_unique_numbers_and_hashed_tokens(): void
    {
        $this->asAdmin();
        [$response, $ticket] = $this->generate(5);

        $response->assertJsonPath('data.generated_count', 5)->assertJsonPath('data.status', 'generated');
        $this->assertMatchesRegularExpression('/^CR-BATCH-\d{4}-001$/', (string) $response->json('data.batch_code'));
        $this->assertSame(5, MembershipCard::query()->where('status', 'unassigned')->whereNull('membership_id')->count());
        $this->assertSame(5, MembershipCard::query()->distinct()->count('card_number'));
        $this->assertSame(5, MembershipCard::query()->distinct()->count('credential_hash'));

        $tokens = $this->download((string) $response->json('data.id'), $ticket);
        $this->assertCount(5, $tokens);
        foreach ($tokens as $number => $token) {
            $this->assertSame(hash('sha256', $token), MembershipCard::query()->where('card_number', $number)->value('credential_hash'));
        }
        $this->assertTrue(AuditLog::query()->where('action', 'card.batch_created')->exists());
        $this->assertTrue(AuditLog::query()->where('action', 'card.batch_exported')->exists());
        $this->assertSame('exported', CardBatch::query()->sole()->status->value);
    }

    public function test_the_second_batch_gets_the_next_code(): void
    {
        $this->asAdmin();
        $this->generate(1);
        [$second] = $this->generate(1);

        $this->assertMatchesRegularExpression('/-002$/', (string) $second->json('data.batch_code'));
    }

    public function test_one_thousand_cards_generate_quickly(): void
    {
        $actor = $this->admin('admin');
        $start = microtime(true);
        $result = app(GenerateCardBatch::class)($actor, 1000);

        $this->assertLessThan(15.0, microtime(true) - $start);
        $this->assertCount(1000, $result['tokens']);
        $this->assertSame(1000, MembershipCard::query()->count());
        $this->assertSame(1000, count(array_unique($result['tokens'])));
    }

    public function test_a_failure_halfway_leaves_no_partial_batch(): void
    {
        $actor = $this->admin('admin');
        // The audit write is the last step, after every card row: making it fail must undo them all.
        AuditLog::creating(static function (): never {
            throw new \RuntimeException('boom');
        });

        try {
            app(GenerateCardBatch::class)($actor, 600);
            $this->fail('expected failure');
        } catch (\RuntimeException) {
        }

        $this->assertSame(0, MembershipCard::query()->count());
        $this->assertSame(0, CardBatch::query()->count());
    }

    // --- export --------------------------------------------------------------------------------------

    public function test_the_export_can_only_be_downloaded_once_and_only_by_the_generating_admin(): void
    {
        $this->asAdmin();
        [$response, $ticket] = $this->generate(2);
        $batch = (string) $response->json('data.id');

        $this->actingAsAdmin($this->admin('admin'));
        $this->postJson("/api/v1/admin/card-batches/{$batch}/export", ['ticket' => $ticket])->assertStatus(409); // someone else

        $this->actingAsAdmin(User::query()->find(CardBatch::query()->sole()->created_by_user_id));
        $this->assertCount(2, $this->download($batch, $ticket));
        $this->postJson("/api/v1/admin/card-batches/{$batch}/export", ['ticket' => $ticket])->assertStatus(409)->assertJsonPath('code', 'export_unavailable');
    }

    public function test_no_listing_endpoint_reveals_a_token(): void
    {
        $this->asAdmin();
        [$response, $ticket] = $this->generate(2);
        $tokens = $this->download((string) $response->json('data.id'), $ticket);

        $bodies = $this->getJson('/api/v1/admin/cards')->getContent().$this->getJson('/api/v1/admin/card-batches')->getContent();
        foreach ($tokens as $token) {
            $this->assertStringNotContainsString($token, $bodies);
            $this->assertStringNotContainsString(hash('sha256', $token), $bodies);
        }
    }

    public function test_batch_and_export_endpoints_are_not_open_to_the_wrong_people(): void
    {
        $calls = [['getJson', '/api/v1/admin/card-batches'], ['postJson', '/api/v1/admin/card-batches'], ['getJson', '/api/v1/admin/cards/summary']];
        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized();
        }
        $this->actingAsCustomer($this->customer);
        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized();
        }
        $this->asAdmin('content_manager');
        $this->postJson('/api/v1/admin/card-batches', ['quantity' => 5])->assertForbidden();
        $this->assertSame(0, CardBatch::query()->count());
    }

    public function test_quantity_is_validated(): void
    {
        $this->asAdmin();
        foreach ([0, -1, 'abc', 100001] as $bad) {
            $this->postJson('/api/v1/admin/card-batches', ['quantity' => $bad])->assertUnprocessable();
        }
    }

    // --- scan ----------------------------------------------------------------------------------------

    public function test_an_unassigned_card_says_it_is_not_activated_and_nothing_else(): void
    {
        $this->asAdmin();
        [$response, $ticket] = $this->generate(1);
        $token = array_values($this->download((string) $response->json('data.id'), $ticket))[0];

        $this->postJson('/api/v1/verify', ['token' => $token])->assertOk()
            ->assertJsonPath('data.result', 'unassigned')->assertJsonPath('data.valid', false)->assertJsonPath('data.member', null);
    }

    // --- assign / unassign ---------------------------------------------------------------------------

    public function test_assigning_makes_the_card_work_and_unassigning_stops_it_with_history_kept(): void
    {
        $this->asAdmin();
        [$response, $ticket] = $this->generate(1);
        $token = array_values($this->download((string) $response->json('data.id'), $ticket))[0];
        $card = MembershipCard::query()->sole();

        $this->postJson("/api/v1/admin/cards/{$card->public_id}/assign", ['membership' => $this->membership->public_id])->assertOk()
            ->assertJsonPath('data.status', 'active')->assertJsonPath('data.membership.member_name', 'Kamal Silva');
        $this->assertSame('active', $this->verdict($token));

        $this->postJson("/api/v1/admin/cards/{$card->public_id}/assign", ['membership' => $this->membership->public_id])->assertStatus(409)->assertJsonPath('code', 'card_not_assignable');

        $this->postJson("/api/v1/admin/cards/{$card->public_id}/unassign", ['reason' => 'wrong person'])->assertOk()->assertJsonPath('data.status', 'unassigned');
        $this->assertSame('unassigned', $this->verdict($token));

        $history = CardAssignment::query()->where('membership_card_id', $card->id)->get();
        $this->assertCount(1, $history);
        $this->assertNotNull($history[0]->unassigned_at);
        $this->assertSame('unassigned', $history[0]->end_reason);

        // The same card can go to the member again; history grows, only one row is open.
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/assign", ['membership' => $this->membership->public_id])->assertOk();
        $this->assertSame(2, CardAssignment::query()->where('membership_card_id', $card->id)->count());
        $this->assertSame(1, CardAssignment::query()->where('membership_card_id', $card->id)->whereNull('unassigned_at')->count());
        $this->getJson("/api/v1/admin/cards/{$card->public_id}/history")->assertOk()->assertJsonCount(2, 'data.assignments');
    }

    public function test_a_blocked_card_cannot_be_assigned_and_a_member_keeps_one_physical_card(): void
    {
        $this->asAdmin();
        $this->generate(2);
        [$one, $two] = MembershipCard::query()->orderBy('id')->get()->all();
        $this->postJson("/api/v1/admin/cards/{$one->public_id}/assign", ['membership' => $this->membership->public_id])->assertOk();

        $this->postJson("/api/v1/admin/cards/{$two->public_id}/assign", ['membership' => $this->membership->public_id])->assertStatus(409)->assertJsonPath('code', 'card_already_active');
        $this->assertSame(CardStatus::Unassigned, $two->fresh()->status);

        $this->postJson("/api/v1/admin/cards/{$one->public_id}/block")->assertOk();
        $this->postJson("/api/v1/admin/cards/{$one->public_id}/assign", ['membership' => $this->membership->public_id])->assertStatus(409);
    }

    public function test_assignment_needs_its_own_ability(): void
    {
        $this->asAdmin();
        $this->generate(1);
        $card = MembershipCard::query()->sole();

        $this->asAdmin('content_manager');
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/assign", ['membership' => $this->membership->public_id])->assertForbidden();
        $this->assertSame(CardStatus::Unassigned, $card->fresh()->status);
    }

    // --- the acceptance scenario ---------------------------------------------------------------------

    public function test_assign_scan_lose_replace_from_stock_and_read_the_history(): void
    {
        $this->asAdmin();
        [$response, $ticket] = $this->generate(2);
        $tokenByNumber = $this->download((string) $response->json('data.id'), $ticket);
        [$old, $new] = MembershipCard::query()->orderBy('id')->get()->all();
        $oldToken = $tokenByNumber[$old->card_number];
        $newToken = $tokenByNumber[$new->card_number];

        $this->postJson("/api/v1/admin/cards/{$old->public_id}/assign", ['membership' => $this->membership->public_id])->assertOk();
        $this->assertSame('active', $this->verdict($oldToken));
        $this->assertSame('unassigned', $this->verdict($newToken));

        $this->postJson("/api/v1/admin/cards/{$old->public_id}/lost")->assertOk();
        $this->assertSame('card_invalid', $this->verdict($oldToken));

        $this->postJson("/api/v1/admin/cards/{$old->public_id}/replacement", ['replacement_card' => $new->public_id])->assertCreated()
            ->assertJsonPath('data.id', $new->public_id)->assertJsonPath('data.status', 'active')->assertJsonMissingPath('verification');

        $this->assertSame('card_invalid', $this->verdict($oldToken));
        $this->assertSame('active', $this->verdict($newToken));
        $this->assertSame(CardStatus::Replaced, $old->fresh()->status);
        $this->assertSame($new->id, $old->fresh()->replaced_by_card_id);

        $assignments = CardAssignment::query()->orderBy('id')->get();
        $this->assertCount(2, $assignments);
        $this->assertSame($old->id, $assignments[0]->membership_card_id);
        $this->assertSame('replaced', $assignments[0]->end_reason);
        $this->assertNull($assignments[1]->unassigned_at);
        $this->assertSame($new->id, $assignments[1]->membership_card_id);
    }

    public function test_only_an_unassigned_card_can_be_the_replacement(): void
    {
        $this->asAdmin();
        $this->generate(2);
        [$a, $b] = MembershipCard::query()->orderBy('id')->get()->all();
        $this->postJson("/api/v1/admin/cards/{$a->public_id}/assign", ['membership' => $this->membership->public_id])->assertOk();

        $this->postJson("/api/v1/admin/cards/{$a->public_id}/replacement", ['replacement_card' => $a->public_id])->assertStatus(409);
        $this->postJson("/api/v1/admin/cards/{$a->public_id}/replacement", ['replacement_card' => str_repeat('A', 26)])->assertStatus(409);
        $this->assertSame(CardStatus::Active, $a->fresh()->status);
        $this->assertSame(CardStatus::Unassigned, $b->fresh()->status);
    }

    public function test_summary_counts_every_status(): void
    {
        $this->asAdmin();
        $this->generate(3);
        $card = MembershipCard::query()->first();
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/assign", ['membership' => $this->membership->public_id]);

        $this->getJson('/api/v1/admin/cards/summary')->assertOk()
            ->assertJsonPath('data.total', 3)->assertJsonPath('data.by_status.unassigned', 2)->assertJsonPath('data.by_status.active', 1);
    }

    public function test_untouched_batch_is_deleted_with_its_cards(): void
    {
        $this->asAdmin();
        [$response] = $this->generate(3);
        $id = (string) $response->json('data.id');

        $this->deleteJson("/api/v1/admin/card-batches/{$id}")->assertNoContent();

        $this->assertSame(0, CardBatch::query()->count());
        $this->assertSame(0, MembershipCard::query()->count());
        $this->assertTrue(AuditLog::query()->where('action', 'card.batch_deleted')->exists());
    }

    public function test_batch_with_an_assigned_card_cannot_be_deleted(): void
    {
        $this->asAdmin();
        [$response] = $this->generate(3);
        $id = (string) $response->json('data.id');
        $card = MembershipCard::query()->first();
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/assign", ['membership' => $this->membership->public_id])->assertOk();
        $this->postJson("/api/v1/admin/cards/{$card->public_id}/unassign")->assertOk();

        // Even after unassigning, the assignment history must survive.
        $this->deleteJson("/api/v1/admin/card-batches/{$id}")->assertStatus(409);

        $this->assertSame(1, CardBatch::query()->count());
        $this->assertSame(3, MembershipCard::query()->count());
    }
}
