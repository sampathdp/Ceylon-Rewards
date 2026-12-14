<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Models\Notification;
use App\Modules\Identity\Actions\SuspendCustomer;
use App\Modules\Identity\Auth\CustomerTokens;
use App\Modules\Identity\Models\CustomerAccessToken;
use App\Modules\Identity\Models\LoginOtp;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Organizations\Actions\CreateOrganization;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Partners\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * The customer mobile app's API surface: bearer-token sign-in (existing customers only), every
 * `/me` endpoint over a token with no session or CSRF, token lifetime and revocation, isolation
 * between customers, and the organization-scoped catalogue (search, filters, detail views).
 */
class MobileApiTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->alice = $this->customer('alice@example.test');
        $this->bob = $this->customer('bob@example.test');
    }

    // --- helpers -------------------------------------------------------------------------------

    private function tokenFor(string $email, string $device = 'Test phone'): string
    {
        $this->fresh();

        return (string) $this->postJson('/api/v1/auth/tokens', [
            'email' => $email, 'password' => self::PASSWORD, 'device_name' => $device,
        ])->assertCreated()->json('data.access_token');
    }

    /** A new "process" carrying only the bearer token: no cookies, no cached guard user. */
    private function app_(?string $token): static
    {
        $this->fresh();
        if ($token !== null) {
            $this->withHeader('Authorization', 'Bearer '.$token);
        }

        return $this;
    }

    private function fresh(): void
    {
        $this->flushHeaders();
        $this->browser([]);
        $this->withCredentials = false;
    }

    private function assertNoCookies(TestResponse $response): void
    {
        $this->assertSame([], $response->headers->getCookies(), 'a bearer request must not set cookies');
    }

    private function membershipFor(User $customer, array $state = []): Membership
    {
        return Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => MembershipPlan::factory()] + $state);
    }

    private function notify(User $user, string $subject): Notification
    {
        $note = new Notification(['user_id' => $user->id, 'channel' => NotificationChannel::InApp, 'type' => 'offer.new', 'subject' => $subject, 'body' => 'Body']);
        $note->save();

        return $note;
    }

    // --- sign-in ---------------------------------------------------------------------------------

    public function test_an_existing_customer_gets_a_hashed_bearer_token(): void
    {
        $this->fresh();
        $response = $this->postJson('/api/v1/auth/tokens', [
            'email' => 'alice@example.test', 'password' => self::PASSWORD, 'device_name' => 'Pixel 8',
        ])->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.customer.email', 'alice@example.test')
            ->assertJsonPath('data.idle_timeout_days', 30);

        $this->assertNoCookies($response);
        $token = (string) $response->json('data.access_token');
        $this->assertStringStartsWith(CustomerTokens::PREFIX, $token);

        $row = CustomerAccessToken::query()->sole();
        $this->assertSame($this->alice->id, $row->user_id);
        $this->assertSame('Pixel 8', $row->name);
        $this->assertSame(hash('sha256', $token), $row->token_hash);
        $this->assertDatabaseMissing('customer_access_tokens', ['token_hash' => $token]);
    }

    public function test_wrong_password_unknown_email_admins_and_suspended_accounts_get_the_same_401(): void
    {
        $admin = $this->admin('super_admin');
        $suspended = $this->customer('sus@example.test');
        $suspended->forceFill(['status' => 'suspended'])->save();

        foreach ([['alice@example.test', 'wrong password!!'], ['nobody@example.test', self::PASSWORD], [$admin->email, self::PASSWORD], ['sus@example.test', self::PASSWORD]] as [$email, $password]) {
            $this->fresh();
            $this->postJson('/api/v1/auth/tokens', ['email' => $email, 'password' => $password, 'device_name' => 'x'])
                ->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');
        }

        $this->assertSame(0, CustomerAccessToken::query()->count());
    }

    public function test_device_name_is_required(): void
    {
        $this->fresh();
        $this->postJson('/api/v1/auth/tokens', ['email' => 'alice@example.test', 'password' => self::PASSWORD])
            ->assertUnprocessable();
    }

    public function test_sms_code_sign_in_issues_a_token_and_burns_the_code(): void
    {
        $phone = '+94771234567';
        $this->alice->forceFill(['phone' => $phone])->save();
        $otp = new LoginOtp;
        $otp->forceFill(['phone' => $phone, 'code_hash' => LoginOtp::hash($phone, '123456'), 'attempts' => 0, 'expires_at' => now()->addMinutes(5), 'created_at' => now()])->save();

        $this->fresh();
        $this->postJson('/api/v1/auth/tokens/otp', ['phone' => $phone, 'code' => '654321', 'device_name' => 'x'])
            ->assertUnauthorized()->assertJsonPath('code', 'invalid_otp');
        $token = $this->postJson('/api/v1/auth/tokens/otp', ['phone' => $phone, 'code' => '123456', 'device_name' => 'iPhone'])
            ->assertCreated()->json('data.access_token');
        $this->postJson('/api/v1/auth/tokens/otp', ['phone' => $phone, 'code' => '123456', 'device_name' => 'iPhone'])
            ->assertUnauthorized();

        $this->app_($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'alice@example.test');
    }

    public function test_otp_request_and_forgot_password_answer_the_same_for_unknown_accounts_without_a_session(): void
    {
        $this->fresh();
        $this->assertNoCookies($this->postJson('/api/v1/auth/tokens/otp/request', ['phone' => '+94771234999'])->assertStatus(202));
        $this->assertNoCookies($this->postJson('/api/v1/auth/tokens/forgot-password', ['email' => 'nobody@example.test'])->assertStatus(202));
    }

    public function test_there_is_no_registration_on_the_token_surface(): void
    {
        $this->fresh();
        $this->postJson('/api/v1/auth/tokens/register', ['email' => 'new@example.test'])->assertNotFound();
    }

    // --- using the token -----------------------------------------------------------------------

    public function test_every_customer_endpoint_works_over_a_token_without_session_or_csrf(): void
    {
        config(['security.csrf_enforced_in_tests' => true]);
        $this->membershipFor($this->alice, ['status' => MembershipStatus::Active, 'starts_at' => now()->subDay(), 'expires_at' => now()->addYear()]);
        $token = $this->tokenFor('alice@example.test');

        foreach (['/api/v1/me', '/api/v1/me/membership', '/api/v1/me/memberships', '/api/v1/me/card', '/api/v1/me/notifications', '/api/v1/me/organization'] as $url) {
            $this->assertNoCookies($this->app_($token)->getJson($url)->assertOk());
        }

        // State-changing requests need no XSRF token when authenticated by bearer.
        $this->app_($token)->patchJson('/api/v1/me', ['first_name' => 'Alicia'])->assertOk()->assertJsonPath('data.first_name', 'Alicia');
        $qr = $this->app_($token)->postJson('/api/v1/me/card/qr')->assertOk()->json('data.qr_payload');
        $this->assertIsString($qr);
        $this->assertStringContainsString('#', $qr, 'the QR payload is the existing verification URL with the token in the fragment');
    }

    public function test_cookie_requests_still_need_csrf(): void
    {
        $cookies = $this->signIn('customer', 'alice@example.test');
        config(['security.csrf_enforced_in_tests' => true]);

        $this->browser($cookies)->patchJson('/api/v1/me', ['first_name' => 'X'])->assertStatus(419);
    }

    public function test_a_bad_bearer_token_never_falls_back_to_a_session_cookie(): void
    {
        $cookies = $this->signIn('customer', 'alice@example.test');
        $this->browser($cookies)->getJson('/api/v1/me')->assertOk();

        $this->browser($cookies)->withHeader('Authorization', 'Bearer crt_not-a-real-token')
            ->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
    }

    public function test_tokens_are_not_accepted_on_admin_routes(): void
    {
        $token = $this->tokenFor('alice@example.test');

        $this->app_($token)->getJson('/api/v1/admin/customers')->assertUnauthorized();
    }

    public function test_sign_out_revokes_only_this_device(): void
    {
        $phone = $this->tokenFor('alice@example.test', 'Phone');
        $tablet = $this->tokenFor('alice@example.test', 'Tablet');

        $this->app_($phone)->deleteJson('/api/v1/auth/tokens/current')->assertNoContent();
        $this->app_($phone)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app_($tablet)->getJson('/api/v1/me')->assertOk();
    }

    public function test_sign_out_endpoint_needs_a_bearer_token(): void
    {
        $cookies = $this->signIn('customer', 'alice@example.test');

        $this->browser($cookies)->deleteJson('/api/v1/auth/tokens/current')->assertNotFound();
    }

    public function test_idle_and_absolute_expiry_end_the_token(): void
    {
        $idle = $this->tokenFor('alice@example.test', 'Idle');
        $old = $this->tokenFor('alice@example.test', 'Old');
        CustomerAccessToken::query()->where('name', 'Idle')->update(['last_used_at' => now()->subDays(31)]);
        CustomerAccessToken::query()->where('name', 'Old')->update(['expires_at' => now()->subMinute()]);

        $this->app_($idle)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app_($old)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertSame(0, CustomerAccessToken::query()->count(), 'dead tokens are deleted when presented');
    }

    public function test_changing_the_password_keeps_this_device_and_ends_the_others(): void
    {
        $here = $this->tokenFor('alice@example.test', 'Here');
        $other = $this->tokenFor('alice@example.test', 'Other');

        $this->app_($here)->putJson('/api/v1/me/password', ['current_password' => 'wrong', 'password' => 'a brand new passphrase 42', 'password_confirmation' => 'a brand new passphrase 42'])
            ->assertUnprocessable();
        $this->app_($here)->putJson('/api/v1/me/password', ['current_password' => self::PASSWORD, 'password' => 'a brand new passphrase 42', 'password_confirmation' => 'a brand new passphrase 42'])
            ->assertNoContent();

        $this->app_($here)->getJson('/api/v1/me')->assertOk();
        $this->app_($other)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_suspension_revokes_every_token(): void
    {
        $token = $this->tokenFor('alice@example.test');

        app(SuspendCustomer::class)->suspend($this->alice, 'test');

        $this->app_($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertSame(0, CustomerAccessToken::query()->count());
    }

    public function test_device_limit_drops_the_least_recently_used(): void
    {
        config(['security.mobile_tokens.max_per_user' => 2]);
        $first = $this->tokenFor('alice@example.test', 'One');
        CustomerAccessToken::query()->update(['last_used_at' => now()->subDay()]);
        $this->tokenFor('alice@example.test', 'Two');
        $this->tokenFor('alice@example.test', 'Three');

        $this->assertSame(['Three', 'Two'], CustomerAccessToken::query()->orderBy('name')->pluck('name')->all());
        $this->app_($first)->getJson('/api/v1/me')->assertUnauthorized();
    }

    // --- isolation -----------------------------------------------------------------------------

    public function test_a_token_only_ever_reaches_its_own_customer(): void
    {
        $this->membershipFor($this->bob, ['membership_number' => 'CR-BOB-0001', 'status' => MembershipStatus::Active, 'starts_at' => now()->subDay(), 'expires_at' => now()->addYear()]);
        $bobsNote = $this->notify($this->bob, 'For Bob');
        $token = $this->tokenFor('alice@example.test');

        $this->app_($token)->getJson('/api/v1/me')->assertJsonPath('data.email', 'alice@example.test');
        $this->app_($token)->getJson('/api/v1/me/membership')->assertJsonPath('data', null);
        $this->app_($token)->getJson('/api/v1/me/memberships')->assertJsonCount(0, 'data');
        $this->app_($token)->getJson('/api/v1/me/card')->assertJsonPath('data', null);
        $this->app_($token)->postJson('/api/v1/me/card/qr')->assertNotFound();
        $this->app_($token)->getJson('/api/v1/me/notifications')->assertJsonCount(0, 'data');
        $this->app_($token)->postJson("/api/v1/me/notifications/{$bobsNote->public_id}/read")->assertNotFound();
        $this->assertNull($bobsNote->fresh()->read_at);
    }

    public function test_notifications_report_unread_count_and_can_all_be_marked_read(): void
    {
        foreach (['One', 'Two'] as $subject) {
            $this->notify($this->alice, $subject);
        }
        $token = $this->tokenFor('alice@example.test');

        $this->app_($token)->getJson('/api/v1/me/notifications')->assertJsonPath('meta.unread_count', 2);
        $this->app_($token)->postJson('/api/v1/me/notifications/read-all')->assertOk()->assertJsonPath('data.marked_read', 2);
        $this->app_($token)->getJson('/api/v1/me/notifications')->assertJsonPath('meta.unread_count', 0);
    }

    public function test_membership_states_are_reported_as_effective_status(): void
    {
        $token = $this->tokenFor('alice@example.test');
        $this->membershipFor($this->alice, ['status' => MembershipStatus::Expired, 'starts_at' => now()->subYears(2), 'expires_at' => now()->subYear()]);
        $this->membershipFor($this->alice, ['status' => MembershipStatus::Suspended, 'starts_at' => now()->subMonth(), 'expires_at' => now()->addYear()]);

        $this->app_($token)->getJson('/api/v1/me/memberships')->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.status', 'suspended')->assertJsonPath('data.1.status', 'expired');
        $this->app_($token)->getJson('/api/v1/me/card')->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.qr_available', false);
        $this->app_($token)->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'membership_not_active');
    }

    // --- catalogue -----------------------------------------------------------------------------

    public function test_platform_members_see_the_network_with_search_filters_and_detail(): void
    {
        $spa = Partner::factory()->active()->create(['business_name' => 'Lotus Spa', 'slug' => 'lotus-spa']);
        $cafe = Partner::factory()->active()->create(['business_name' => 'Harbour Cafe', 'slug' => 'harbour-cafe']);
        $soon = PartnerOffer::factory()->create(['partner_id' => $spa->id, 'title' => 'Massage week', 'ends_at' => now()->addDays(3)]);
        $later = PartnerOffer::factory()->create(['partner_id' => $cafe->id, 'title' => 'Coffee club', 'ends_at' => now()->addMonths(2)]);
        $lapsed = PartnerOffer::factory()->lapsed()->create(['partner_id' => $cafe->id]);
        $token = $this->tokenFor('alice@example.test');

        $this->app_($token)->getJson('/api/v1/me/organization/partners')->assertOk()->assertJsonCount(2, 'data');
        $this->app_($token)->getJson('/api/v1/me/organization/offers?q=massage')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $soon->public_id);
        $this->app_($token)->getJson('/api/v1/me/organization/offers?q=harbour')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $later->public_id);
        $this->app_($token)->getJson('/api/v1/me/organization/offers?expiring_within_days=7')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $soon->public_id);
        $this->app_($token)->getJson('/api/v1/me/organization/offers?partner=harbour-cafe')->assertJsonCount(1, 'data');

        $this->app_($token)->getJson('/api/v1/me/organization/partners/lotus-spa')->assertOk()->assertJsonPath('data.name', 'Lotus Spa');
        $this->app_($token)->getJson("/api/v1/me/organization/offers/{$soon->public_id}")->assertOk()->assertJsonPath('data.partner.slug', 'lotus-spa');
        $this->app_($token)->getJson("/api/v1/me/organization/offers/{$lapsed->public_id}")->assertNotFound();
    }

    public function test_organization_members_only_see_assigned_partners_and_offers(): void
    {
        $organization = app(CreateOrganization::class)($this->admin('super_admin'), ['slug' => 'acme', 'name' => 'Acme']);
        $this->alice->customerProfile->forceFill(['organization_id' => $organization->id])->save();

        $assigned = Partner::factory()->active()->create(['slug' => 'assigned']);
        $other = Partner::factory()->active()->create(['slug' => 'other']);
        $assignedOffer = PartnerOffer::factory()->create(['partner_id' => $assigned->id]);
        $unassignedOffer = PartnerOffer::factory()->create(['partner_id' => $assigned->id]);
        $otherOffer = PartnerOffer::factory()->create(['partner_id' => $other->id]);
        DB::table('organization_partner_assignments')->insert(['organization_id' => $organization->id, 'partner_id' => $assigned->id, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('organization_offer_assignments')->insert(['organization_id' => $organization->id, 'partner_offer_id' => $assignedOffer->id, 'created_at' => now(), 'updated_at' => now()]);

        $token = $this->tokenFor('alice@example.test');

        $this->app_($token)->getJson('/api/v1/me/organization')->assertJsonPath('data.slug', 'acme');
        $this->app_($token)->getJson('/api/v1/me/organization/partners')->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', 'assigned');
        $this->app_($token)->getJson('/api/v1/me/organization/partners/other')->assertNotFound();
        $this->app_($token)->getJson('/api/v1/me/organization/offers')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $assignedOffer->public_id);
        $this->app_($token)->getJson("/api/v1/me/organization/offers/{$unassignedOffer->public_id}")->assertNotFound();
        $this->app_($token)->getJson("/api/v1/me/organization/offers/{$otherOffer->public_id}")->assertNotFound();

        // Bob (platform) sees the whole network.
        $bob = $this->tokenFor('bob@example.test');
        $this->app_($bob)->getJson('/api/v1/me/organization/partners')->assertJsonCount(2, 'data');
        $this->assertTrue(Organization::platform()->is_platform);
    }
}
