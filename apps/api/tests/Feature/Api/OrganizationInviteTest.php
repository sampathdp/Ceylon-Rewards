<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Identity\Models\User;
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
}
