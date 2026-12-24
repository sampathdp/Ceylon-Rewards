<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Cards\Actions\AssignNextStockCard;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Actions\CreateOrganization;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Card stock belongs to an organization: its cards carry the organization's prefix and only its members get them. */
class OrganizationCardStockTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $admin;

    private Organization $acme;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->admin = $this->admin('super_admin');
        $this->acme = app(CreateOrganization::class)($this->admin, ['slug' => 'acme', 'name' => 'Acme']);
        $this->actingAsAdmin($this->admin);
    }

    private function batch(int $quantity, ?Organization $organization = null): string
    {
        return (string) $this->postJson('/api/v1/admin/card-batches', array_filter([
            'quantity' => $quantity, 'organization' => $organization?->public_id,
        ]))->assertCreated()->json('data.id');
    }

    private function membership(Organization $organization): Membership
    {
        $plan = MembershipPlan::factory()->create(['organization_id' => $organization->id]);
        $customer = $this->customer();
        $customer->customerProfile->forceFill(['organization_id' => $organization->id])->save();

        return Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => $plan->id]);
    }

    public function test_a_new_organization_gets_its_own_card_prefix(): void
    {
        $this->assertSame('ACME', $this->acme->settings->card_prefix);
        $this->assertSame('CR', Organization::platform()->settings->card_prefix);

        // `CR` is the platform's, so an organization whose slug would produce it gets another one.
        $cr = app(CreateOrganization::class)($this->admin, ['slug' => 'cr', 'name' => 'CR Club']);
        $this->assertNotSame('CR', $cr->settings->card_prefix);
    }

    public function test_a_batch_is_made_for_one_organization_and_numbered_with_its_prefix(): void
    {
        $year = now()->format('Y');

        $this->postJson('/api/v1/admin/card-batches', ['quantity' => 2, 'organization' => $this->acme->public_id])->assertCreated()
            ->assertJsonPath('data.batch_code', "ACME-BATCH-{$year}-001")
            ->assertJsonPath('data.organization.slug', 'acme');
        $this->postJson('/api/v1/admin/card-batches', ['quantity' => 1])->assertCreated()
            ->assertJsonPath('data.batch_code', "CR-BATCH-{$year}-001")
            ->assertJsonPath('data.organization.is_platform', true);
        $this->batch(1, $this->acme);

        $this->assertSame(['ACME-0001', 'ACME-0002', 'CR-0001', 'ACME-0003'], MembershipCard::query()->orderBy('id')->pluck('card_number')->all());
    }

    public function test_an_unknown_organization_is_refused(): void
    {
        $this->postJson('/api/v1/admin/card-batches', ['quantity' => 1, 'organization' => str_repeat('0', 26)])->assertNotFound();
        $this->assertSame(0, MembershipCard::query()->count());
    }

    public function test_a_member_is_given_the_next_card_of_their_own_organization(): void
    {
        $this->batch(2);
        $this->batch(2, $this->acme);

        $assign = app(AssignNextStockCard::class);
        $acme = $assign($this->admin, $this->membership($this->acme));
        $platform = $assign($this->admin, $this->membership(Organization::platform()));

        $this->assertSame(AssignNextStockCard::ASSIGNED, $acme['outcome']);
        $this->assertSame('ACME-0001', $acme['card']?->card_number);
        $this->assertSame('CR-0001', $platform['card']?->card_number);
    }

    public function test_first_platform_numbers_are_held_and_the_member_number_follows_the_card(): void
    {
        config(['security.cards.held_numbers' => 10]);
        $this->batch(12);
        $member = $this->membership(Organization::platform());

        $result = app(AssignNextStockCard::class)($this->admin, $member);

        $this->assertSame('CR-0011', $result['card']?->card_number);
        $this->assertSame('CR-0011', $member->refresh()->membership_number);
    }

    public function test_another_organizations_stock_is_never_used(): void
    {
        $this->batch(3);

        $result = app(AssignNextStockCard::class)($this->admin, $this->membership($this->acme));

        $this->assertSame(AssignNextStockCard::OUT_OF_STOCK, $result['outcome']);
        $this->assertSame(0, MembershipCard::query()->whereNotNull('membership_id')->count());
    }

    public function test_staff_cannot_hand_a_card_to_a_member_of_another_organization(): void
    {
        $this->batch(1);
        $this->batch(1, $this->acme);
        $platformCard = MembershipCard::query()->where('card_number', 'CR-0001')->sole();
        $acmeCard = MembershipCard::query()->where('card_number', 'ACME-0001')->sole();
        $member = $this->membership($this->acme);

        $this->postJson("/api/v1/admin/cards/{$platformCard->public_id}/assign", ['membership' => $member->public_id])
            ->assertStatus(409)->assertJsonPath('code', 'card_organization_mismatch');
        $this->postJson("/api/v1/admin/cards/{$acmeCard->public_id}/assign", ['membership' => $member->public_id])->assertOk()
            ->assertJsonPath('data.batch.organization.name', 'Acme');
    }

    public function test_a_replacement_from_stock_must_come_from_the_members_organization(): void
    {
        $this->batch(1, $this->acme);
        $this->batch(1);
        $member = $this->membership($this->acme);
        app(AssignNextStockCard::class)($this->admin, $member);
        $held = MembershipCard::query()->where('card_number', 'ACME-0001')->sole();
        $foreign = MembershipCard::query()->where('card_number', 'CR-0001')->sole();

        $this->postJson("/api/v1/admin/cards/{$held->public_id}/replacement", ['replacement_card' => $foreign->public_id, 'reason' => 'damaged'])
            ->assertStatus(409)->assertJsonPath('code', 'card_organization_mismatch');
    }

    public function test_batches_and_cards_can_be_listed_per_organization(): void
    {
        $this->batch(2);
        $this->batch(3, $this->acme);

        $this->getJson('/api/v1/admin/card-batches?organization='.$this->acme->public_id)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.organization.slug', 'acme');
        $this->getJson('/api/v1/admin/cards?organization='.$this->acme->public_id)->assertOk()->assertJsonCount(3, 'data');
    }
}
