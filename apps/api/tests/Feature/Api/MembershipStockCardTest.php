<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Cards\Actions\GenerateCardBatch;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** A sale takes the next card from the manufactured stock; it never mints a card with a new number. */
class MembershipStockCardTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $admin;

    private MembershipPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->admin = $this->admin('admin');
        $this->plan = MembershipPlan::factory()->create(['duration_months' => 12]);
        $this->actingAsAdmin($this->admin);
    }

    private function stock(int $quantity): void
    {
        app(GenerateCardBatch::class)($this->admin, $quantity);
    }

    private function sell(string $email, string $status = 'active'): TestResponse
    {
        $customer = $this->customer($email);

        return $this->postJson('/api/v1/admin/memberships', ['customer_id' => $customer->public_id, 'plan_id' => $this->plan->public_id, 'status' => $status]);
    }

    public function test_a_new_membership_gets_the_next_unassigned_card_in_order(): void
    {
        $this->stock(3);

        $first = $this->sell('one@example.test')->assertCreated();
        $second = $this->sell('two@example.test')->assertCreated();

        $numbers = MembershipCard::query()->orderBy('id')->pluck('card_number')->all();
        $first->assertJsonPath('card_assignment.outcome', 'assigned')->assertJsonPath('card_assignment.card_number', $numbers[0])->assertJsonPath('data.card_number', $numbers[0]);
        $second->assertJsonPath('card_assignment.card_number', $numbers[1]);

        $this->assertSame(1, MembershipCard::query()->where('status', CardStatus::Unassigned->value)->count());
        $this->assertSame(3, MembershipCard::query()->count(), 'no card was minted outside the batch');
    }

    public function test_an_empty_stock_still_creates_the_membership_and_says_so(): void
    {
        $response = $this->sell('one@example.test')->assertCreated();

        $response->assertJsonPath('card_assignment.outcome', 'out_of_stock')->assertJsonPath('card_assignment.card_number', null)->assertJsonPath('data.card_number', null);
        $this->assertSame(0, MembershipCard::query()->count(), 'nothing is minted when stock is empty');
    }

    public function test_a_pending_membership_gets_its_card_when_activated(): void
    {
        $this->stock(2);

        $created = $this->sell('one@example.test', 'pending')->assertCreated();
        $created->assertJsonPath('card_assignment.outcome', 'not_applicable');
        $this->assertSame(0, MembershipCard::query()->where('status', CardStatus::Active->value)->count());

        $id = (string) $created->json('data.id');
        $this->postJson("/api/v1/admin/memberships/{$id}/activation")->assertOk()
            ->assertJsonPath('card_assignment.outcome', 'assigned')
            ->assertJsonPath('card_assignment.card_number', MembershipCard::query()->orderBy('id')->value('card_number'));
    }

    public function test_activating_again_does_not_take_a_second_card(): void
    {
        $this->stock(2);
        $created = $this->sell('one@example.test', 'pending')->assertCreated();
        $id = (string) $created->json('data.id');

        $this->postJson("/api/v1/admin/memberships/{$id}/activation")->assertOk();
        $this->postJson("/api/v1/admin/memberships/{$id}/activation")->assertStatus(409);

        $this->assertSame(1, MembershipCard::query()->where('status', CardStatus::Active->value)->count());
    }

    public function test_a_member_cannot_mint_a_digital_card_with_its_own_number_when_digital_cards_are_off(): void
    {
        config(['security.cards.digital_enabled' => false]);
        $customer = $this->customer('member@example.test');
        Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => $this->plan->id]);
        $this->actingAsCustomer($customer);

        $this->getJson('/api/v1/me/card')->assertOk()->assertJsonPath('data.qr_available', false);
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'digital_card_disabled');
        $this->assertSame(0, MembershipCard::query()->count(), 'no card was created');
    }

    public function test_the_list_and_detail_show_the_card_number(): void
    {
        $this->stock(1);
        $created = $this->sell('one@example.test')->assertCreated();
        $number = $created->json('data.card_number');
        $id = (string) $created->json('data.id');

        $this->getJson('/api/v1/admin/memberships')->assertOk()->assertJsonPath('data.0.card_number', $number);
        $this->getJson("/api/v1/admin/memberships/{$id}")->assertOk()->assertJsonPath('data.card_number', $number);
    }
}
