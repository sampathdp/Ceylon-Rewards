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
use Illuminate\Support\Facades\DB;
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

    public function test_every_registration_joins_the_approval_queue(): void
    {
        Notification::fake();
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $this->invite()['secret']]))->assertStatus(202);
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['email' => 'self@example.test', 'phone' => '+94771234569']))->assertStatus(202);

        $this->actingAsAdmin($this->central)->getJson('/api/v1/admin/applications?status=submitted')
            ->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.organization.slug', Organization::platform()->slug)
            ->assertJsonPath('data.1.organization.slug', 'acme');
    }

    public function test_backfill_adds_existing_customers_once(): void
    {
        $this->customer('old@example.test');

        $this->artisan('applications:backfill', ['--dry-run' => true])->expectsOutput('1 customer(s) would be added.')->assertOk();
        $this->artisan('applications:backfill')->expectsOutput('1 customer(s) added.')->assertOk();
        $this->artisan('applications:backfill')->expectsOutput('0 customer(s) added.')->assertOk();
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

    /**
     * Makes a stock batch for Acme and downloads its export.
     *
     * @return array<string, string> card number => registration link secret
     */
    private function stock(int $quantity): array
    {
        $created = $this->actingAsAdmin($this->central)->postJson('/api/v1/admin/card-batches', [
            'quantity' => $quantity, 'organization' => $this->organization->public_id,
        ])->assertCreated();
        $csv = $this->postJson("/api/v1/admin/card-batches/{$created->json('data.id')}/export", ['ticket' => $created->json('export_ticket')])
            ->assertOk()->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", trim($csv))));
        $this->assertSame(['Card Number', 'URL (QR and NFC)', 'Status', 'Registration link'], array_shift($rows));

        $secrets = [];
        foreach ($rows as [$number, , , $link]) {
            parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
            $secrets[$number] = (string) $query['invite'];
        }

        return $secrets;
    }

    private function card(string $number): MembershipCard
    {
        return MembershipCard::query()->where('card_number', $number)->firstOrFail();
    }

    private function membershipFor(User $customer): Membership
    {
        $plan = MembershipPlan::factory()->create(['organization_id' => $this->organization->id]);

        return Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => $plan->id, 'organization_id' => $this->organization->id]);
    }

    private function acmeCustomer(): User
    {
        $customer = $this->customer();
        $customer->customerProfile->forceFill(['organization_id' => $this->organization->id])->save();

        return $customer;
    }

    public function test_every_batch_card_comes_with_a_link_that_gives_the_member_that_card(): void
    {
        $links = $this->stock(3);
        [$first, $second, $third] = array_keys($links);
        // Card links are managed with their batch, not listed with admin invites, and have no time limit.
        $this->getJson("/api/v1/admin/organizations/{$this->organization->public_id}/invites")->assertOk()->assertJsonCount(0, 'data');
        $this->travel(400)->days();

        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $links[$second]])
            ->assertOk()->assertJsonPath('data.card_number', $second)->assertJsonPath('data.expires_at', null);
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $links[$second], 'email' => 'ravi@example.test']))->assertStatus(202);
        $ravi = User::query()->where('email', 'ravi@example.test')->firstOrFail();
        $this->assertSame($this->organization->id, (int) $ravi->customerProfile->organization_id);

        // Used up by the account.
        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $links[$second]])->assertStatus(409)->assertJsonPath('code', 'invite_invalid');

        // Someone else's sale skips the card Ravi registered with; an unused link holds nothing.
        $this->assertSame($first, app(AssignNextStockCard::class)($this->central, $this->membershipFor($this->acmeCustomer()))['card']?->card_number);
        $this->assertSame($third, app(AssignNextStockCard::class)($this->central, $this->membershipFor($this->acmeCustomer()))['card']?->card_number);
        $reserved = collect($this->actingAsAdmin($this->central)->getJson('/api/v1/admin/cards')->assertOk()->json('data'))->pluck('reserved', 'card_number');
        $this->assertTrue($reserved[$second]);

        // Ravi's membership gets his card.
        $result = app(AssignNextStockCard::class)($this->central, $this->membershipFor($ravi));
        $this->assertSame(AssignNextStockCard::ASSIGNED, $result['outcome']);
        $this->assertSame($second, $result['card']?->card_number);
    }

    public function test_a_card_given_to_someone_else_ends_its_unused_link(): void
    {
        $links = $this->stock(1);
        $number = array_key_first($links);

        app(AssignNextStockCard::class)($this->central, $this->membershipFor($this->acmeCustomer()));
        $this->assertSame('active', $this->card($number)->status->value);

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $links[$number]]))
            ->assertStatus(409)->assertJsonPath('code', 'invite_invalid');
    }

    public function test_deleting_an_untouched_batch_removes_its_links(): void
    {
        $links = $this->stock(2);
        $batch = $this->card((string) array_key_first($links))->card_batch_id;
        $this->assertSame(2, OrganizationInvite::query()->whereNotNull('membership_card_id')->count());

        $public = (string) DB::table('card_batches')->where('id', $batch)->value('public_id');
        $this->deleteJson("/api/v1/admin/card-batches/{$public}")->assertNoContent();
        $this->assertSame(0, OrganizationInvite::query()->count());
        $this->postJson('/api/v1/public/invites/lookup', ['invite' => $links[array_key_first($links)]])->assertStatus(409);
    }

    public function test_a_batch_whose_link_was_used_cannot_be_deleted(): void
    {
        $links = $this->stock(1);
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['invite' => $links[array_key_first($links)]]))->assertStatus(202);
        $public = (string) DB::table('card_batches')->value('public_id');

        $this->actingAsAdmin($this->central)->deleteJson("/api/v1/admin/card-batches/{$public}")
            ->assertStatus(409)->assertJsonPath('code', 'batch_in_use');
    }
}
