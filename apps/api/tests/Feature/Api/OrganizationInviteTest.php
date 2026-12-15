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
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Notifications\OrganizationInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Single-use registration links: issued by admins, redeemed once by registration. */
class OrganizationInviteTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $central;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->central = $this->admin('super_admin');
        $this->organization = app(CreateOrganization::class)($this->central, ['slug' => 'acme', 'name' => 'Acme']);
        // Closed to public registration: only invites get in.
        $this->organization->settings->forceFill(['registration_enabled' => false, 'number_prefix' => 'CR/ACME/'])->save();
    }

    /** @param array<string, mixed> $body @return array{id: string, link: string, secret: string} */
    private function invite(array $body = []): array
    {
        $data = $this->actingAsAdmin($this->central)
            ->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites", $body)
            ->assertCreated()->assertJsonPath('data.state', 'pending')->json('data');
        parse_str((string) parse_url($data['link'], PHP_URL_QUERY), $query);

        return ['id' => $data['id'], 'link' => $data['link'], 'secret' => (string) $query['invite']];
    }

    public function test_an_invite_registers_into_a_closed_organization_once(): void
    {
        Notification::fake();
        $invite = $this->invite();
        $this->assertStringStartsWith(rtrim((string) config('api.frontends.web'), '/').'/register?invite=', $invite['link']);
        // Only the hash is stored.
        $this->assertDatabaseMissing('organization_invites', ['token_hash' => $invite['secret']]);

        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $invite['secret']])
            ->assertOk()->assertJsonPath('data.organization.slug', 'acme')->assertJsonPath('data.email', null);

        // Without the invite the organization is closed.
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['organization' => 'acme']))
            ->assertStatus(409)->assertJsonPath('code', 'programme_registration_closed');

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $invite['secret']]))->assertStatus(202);
        $user = User::query()->where('email', 'nimal@example.test')->firstOrFail();
        $this->assertSame($this->organization->id, (int) $user->customerProfile->organization_id);
        $row = OrganizationInvite::query()->where('public_id', $invite['id'])->firstOrFail();
        $this->assertSame('accepted', $row->state());
        $this->assertSame($user->id, $row->accepted_user_id);

        // Used up.
        $this->postJson('/api/v1/auth/register', $this->registrationPayload([
            'invite' => $invite['secret'], 'email' => 'second@example.test', 'phone' => '+94771234568',
        ]))->assertStatus(409)->assertJsonPath('code', 'invite_invalid');
        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $invite['secret']])
            ->assertStatus(409)->assertJsonPath('code', 'invite_invalid');
    }

    public function test_a_personal_invite_only_works_for_its_email_and_can_be_emailed(): void
    {
        Notification::fake();
        $invite = $this->invite(['email' => 'Kamal@Example.test', 'name' => 'Kamal', 'send_email' => true]);
        Notification::assertSentTo(new AnonymousNotifiable, OrganizationInvitation::class,
            static fn ($n, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'kamal@example.test');

        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $invite['secret']])->assertJsonPath('data.email', 'kamal@example.test');
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $invite['secret']]))
            ->assertStatus(422)->assertJsonValidationErrors('email');
        $this->assertSame('pending', OrganizationInvite::query()->where('public_id', $invite['id'])->firstOrFail()->state());

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $invite['secret'], 'email' => 'KAMAL@example.test']))
            ->assertStatus(202);
        $this->assertDatabaseHas('users', ['email' => 'kamal@example.test']);
    }

    public function test_an_existing_account_does_not_use_up_the_invite(): void
    {
        Notification::fake();
        $this->customer('taken@example.test');
        $invite = $this->invite();

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $invite['secret'], 'email' => 'taken@example.test']))
            ->assertStatus(202);
        $this->assertSame('pending', OrganizationInvite::query()->where('public_id', $invite['id'])->firstOrFail()->state());
    }

    public function test_revoked_and_expired_invites_are_refused(): void
    {
        $revoked = $this->invite();
        $this->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites/{$revoked['id']}/revoke")
            ->assertOk()->assertJsonPath('data.state', 'revoked');
        $this->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites/{$revoked['id']}/revoke")
            ->assertStatus(409)->assertJsonPath('code', 'invite_not_pending');

        $expired = $this->invite(['expires_in_days' => 1]);
        $this->travel(2)->days();

        foreach ([$revoked, $expired] as $invite) {
            $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $invite['secret']]))
                ->assertStatus(409)->assertJsonPath('code', 'invite_invalid');
        }
        $this->assertDatabaseMissing('users', ['email' => 'nimal@example.test']);

        $states = $this->actingAsAdmin($this->central)->getJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites")
            ->assertOk()->assertJsonMissingPath('data.0.link')->json('data.*.state');
        $this->assertEqualsCanonicalizing(['revoked', 'expired'], $states);
    }

    public function test_only_admins_who_manage_the_organization_issue_invites(): void
    {
        $this->postJson('/api/v1/auth/register', ['invite' => 'nonsense'])->assertStatus(422);
        $this->postJson('/api/v1/public/invites/lookup', ['invite' => 'nonsense'])->assertStatus(409);

        $outsider = $this->admin('hr_admin');
        $this->actingAsAdmin($outsider)->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites")->assertForbidden();
        $this->actingAsCustomer($this->customer())->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites")
            ->assertUnauthorized();
        $this->actingAsAdmin($this->central)->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites", ['send_email' => true])
            ->assertStatus(409)->assertJsonPath('code', 'invite_email_required');
    }

    /** Makes a stock batch for Acme and returns its cards, lowest number first. @return list<MembershipCard> */
    private function stock(int $quantity): array
    {
        $this->actingAsAdmin($this->central)->postJson('/api/v1/admin/card-batches', [
            'quantity' => $quantity, 'organization' => $this->organization->public_id,
        ])->assertCreated();

        return MembershipCard::query()->orderBy('id')->get()->all();
    }

    private function membershipFor(User $customer): Membership
    {
        $plan = MembershipPlan::factory()->create(['organization_id' => $this->organization->id]);

        return Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => $plan->id, 'organization_id' => $this->organization->id]);
    }

    public function test_a_card_link_reserves_that_card_for_whoever_registers_with_it(): void
    {
        Notification::fake();
        [$first, $second, $third] = $this->stock(3);

        $created = $this->postJson("/api/v1/admin/cards/{$second->public_id}/invite", ['email' => 'ravi@example.test', 'send_email' => true])
            ->assertCreated()->assertJsonPath('data.card_number', $second->card_number)->assertJsonPath('data.organization.name', 'Acme')->json('data');
        Notification::assertSentTo(new AnonymousNotifiable, OrganizationInvitation::class);
        parse_str((string) parse_url($created['link'], PHP_URL_QUERY), $query);

        // One live link per card; the card list shows it is held.
        $this->postJson("/api/v1/admin/cards/{$second->public_id}/invite")->assertStatus(409)->assertJsonPath('code', 'card_already_invited');
        $reserved = collect($this->getJson('/api/v1/admin/cards')->assertOk()->json('data'))->pluck('reserved', 'card_number');
        $this->assertTrue($reserved[$second->card_number]);
        $this->assertFalse($reserved[$first->card_number]);

        // Someone else's sale skips the held card.
        $other = $this->customer();
        $other->customerProfile->forceFill(['organization_id' => $this->organization->id])->save();
        $this->assertSame($first->id, app(AssignNextStockCard::class)($this->central, $this->membershipFor($other))['card']?->id);
        $this->assertSame($third->id, app(AssignNextStockCard::class)($this->central, $this->membershipFor($this->customer()))['card']?->id);

        // The invitee registers and gets the reserved card when their membership gets a card.
        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $query['invite']])->assertJsonPath('data.card_number', $second->card_number);
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $query['invite'], 'email' => 'ravi@example.test']))->assertStatus(202);
        $ravi = User::query()->where('email', 'ravi@example.test')->firstOrFail();
        $result = app(AssignNextStockCard::class)($this->central, $this->membershipFor($ravi));
        $this->assertSame(AssignNextStockCard::ASSIGNED, $result['outcome']);
        $this->assertSame($second->id, $result['card']?->id);
    }

    public function test_only_an_unassigned_stock_card_can_get_a_link_and_revoking_frees_it(): void
    {
        [$card] = $this->stock(1);
        $id = $this->postJson("/api/v1/admin/cards/{$card->public_id}/invite")->assertCreated()->json('data.id');
        $this->postJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites/{$id}/revoke")->assertOk();

        $customer = $this->customer();
        $customer->customerProfile->forceFill(['organization_id' => $this->organization->id])->save();
        $this->assertSame($card->id, app(AssignNextStockCard::class)($this->central, $this->membershipFor($customer))['card']?->id);

        $this->postJson("/api/v1/admin/cards/{$card->public_id}/invite")->assertStatus(409)->assertJsonPath('code', 'card_not_assignable');
        $this->actingAsAdmin($this->admin('content_manager'))->postJson("/api/v1/admin/cards/{$card->public_id}/invite")->assertForbidden();
    }
}
