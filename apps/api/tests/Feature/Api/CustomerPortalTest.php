<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\ConfirmEmailChange;
use App\Modules\Identity\Notifications\EmailAddressChanged;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * The customer portal API: own profile, email change, photo, membership and digital
 * card. Every endpoint is "me": there is no id to swap, so the tests prove that
 * each customer only ever reaches their own data, whatever they send.
 */
class CustomerPortalTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $alice;

    private User $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        Storage::fake('private_media');
        $this->alice = $this->customer('alice@example.test');
        $this->bob = $this->customer('bob@example.test');
    }

    private function membershipFor(User $customer, array $state = []): Membership
    {
        return Membership::factory()->create(['customer_id' => $customer->id, 'membership_plan_id' => MembershipPlan::factory()] + $state);
    }

    // --- authentication boundary -------------------------------------------------------------

    public function test_every_account_endpoint_requires_a_customer_session(): void
    {
        $calls = [
            ['getJson', '/api/v1/me'], ['patchJson', '/api/v1/me'], ['getJson', '/api/v1/me/photo'], ['postJson', '/api/v1/me/photo'],
            ['deleteJson', '/api/v1/me/photo'], ['postJson', '/api/v1/me/email'], ['getJson', '/api/v1/me/membership'],
            ['getJson', '/api/v1/me/card'], ['postJson', '/api/v1/me/card/qr'],
        ];

        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
        }

        // An admin session is not a customer session.
        $this->actingAsAdmin($this->admin('super_admin'));
        foreach ($calls as [$method, $url]) {
            $this->{$method}($url)->assertUnauthorized();
        }
    }

    public function test_sign_in_account_access_and_sign_out_over_http(): void
    {
        $cookies = $this->signIn('customer', 'alice@example.test');

        $this->browser($cookies)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'alice@example.test');

        $this->postJson('/api/v1/auth/logout')->assertNoContent();

        $this->browser($cookies)->getJson('/api/v1/me')->assertUnauthorized();
    }

    // --- profile -------------------------------------------------------------------------------

    public function test_profile_update_changes_allowed_fields_only(): void
    {
        $membership = $this->membershipFor($this->alice);
        $before = $membership->only(['status', 'expires_at', 'membership_number']);
        $originalNumber = $membership->membership_number;
        $this->actingAsCustomer($this->alice);

        $this->patchJson('/api/v1/me', [
            'first_name' => 'Alicia', 'last_name' => 'Fernando', 'phone' => '+94771234567',
            // None of these may be settable by a customer:
            'email' => 'hijack@example.test', 'status' => 'suspended', 'type' => 'admin', 'email_verified_at' => null,
            'membership_status' => 'active', 'expires_at' => '2099-01-01', 'membership_number' => 'CRM-HACKED1',
            'card_status' => 'active', 'discount' => 100, 'photo_media_file_id' => 1, 'user_id' => $this->bob->id, 'roles' => ['super_admin'],
        ])->assertOk()->assertJsonPath('data.first_name', 'Alicia')->assertJsonPath('data.phone', '+94771234567')
            ->assertJsonPath('data.email', 'alice@example.test');

        $this->alice->refresh();
        $this->assertSame('alice@example.test', $this->alice->email);
        $this->assertSame(UserStatus::Active, $this->alice->status);
        $this->assertTrue($this->alice->isCustomer());
        $this->assertNotNull($this->alice->email_verified_at);
        $this->assertNull($this->alice->customerProfile->photo_media_file_id);
        $this->assertNotSame('Alicia', $this->bob->refresh()->customerProfile->first_name, 'only the caller is touched');

        $membership->refresh();
        $this->assertSame($before['status'], $membership->status);
        $this->assertEquals($before['expires_at'], $membership->expires_at);
        $this->assertSame($originalNumber, $membership->membership_number);
    }

    public function test_profile_validation(): void
    {
        $this->actingAsCustomer($this->alice);

        $this->patchJson('/api/v1/me', ['phone' => '0771234567'])->assertUnprocessable()->assertJsonValidationErrors(['phone']);
        $this->patchJson('/api/v1/me', ['first_name' => '<script>'])->assertUnprocessable()->assertJsonValidationErrors(['first_name']);
        $this->patchJson('/api/v1/me', ['first_name' => ''])->assertUnprocessable();
        $this->getJson('/api/v1/me')->assertOk()->assertJsonMissingPath('data.password')->assertJsonPath('data.has_photo', false);
    }

    // --- email change --------------------------------------------------------------------------

    public function test_email_change_needs_the_password_and_the_new_mailbox(): void
    {
        Notification::fake();
        $this->actingAsCustomer($this->alice);

        $this->postJson('/api/v1/me/email', ['email' => 'new@example.test', 'current_password' => 'wrong password'])
            ->assertUnprocessable()->assertJsonValidationErrors(['current_password']);
        Notification::assertNothingSent();

        $this->postJson('/api/v1/me/email', ['email' => 'New@Example.test', 'current_password' => self::PASSWORD])
            ->assertStatus(202)->assertJsonPath('data.status', 'confirmation_sent');

        Notification::assertSentOnDemand(ConfirmEmailChange::class, static fn ($n, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'new@example.test');
        $this->assertSame('alice@example.test', $this->alice->refresh()->email, 'nothing changes until the link is opened');
    }

    public function test_email_change_request_does_not_reveal_whether_the_address_is_taken(): void
    {
        Notification::fake();
        $this->actingAsCustomer($this->alice);

        $taken = $this->postJson('/api/v1/me/email', ['email' => 'bob@example.test', 'current_password' => self::PASSWORD]);
        $free = $this->postJson('/api/v1/me/email', ['email' => 'free@example.test', 'current_password' => self::PASSWORD]);

        $this->assertSame($free->status(), $taken->status());
        $this->assertSame($free->json(), $taken->json());
        Notification::assertSentOnDemandTimes(ConfirmEmailChange::class, 1); // only the free address got a mail
    }

    public function test_opening_the_signed_link_changes_the_email_verifies_it_and_warns_the_old_address(): void
    {
        Notification::fake();
        $url = ConfirmEmailChange::url($this->alice, 'new@example.test');

        $this->get($url)->assertRedirect(config('api.frontends.web').'/account/profile?email_change=done');

        $this->alice->refresh();
        $this->assertSame('new@example.test', $this->alice->email);
        $this->assertNotNull($this->alice->email_verified_at);
        Notification::assertSentOnDemand(EmailAddressChanged::class, static fn ($n, $channels, $notifiable): bool => $notifiable->routes['mail'] === 'alice@example.test');
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.email_changed', 'subject_public_id' => $this->alice->public_id]);

        // The new address now signs in; the old one does not.
        $this->postJson('/api/v1/auth/login', ['email' => 'new@example.test', 'password' => self::PASSWORD])->assertOk();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/login', ['email' => 'alice@example.test', 'password' => self::PASSWORD])->assertUnauthorized();
    }

    public function test_email_change_links_cannot_be_tampered_with_or_reused_after_the_email_moved_on(): void
    {
        $url = ConfirmEmailChange::url($this->alice, 'new@example.test');

        // Swapping the target address breaks the signature.
        $this->get(str_replace('new%40example.test', 'evil%40example.test', $url))->assertForbidden();
        $this->get(preg_replace('/signature=[^&]+/', 'signature=forged', $url))->assertForbidden();
        $this->assertSame('alice@example.test', $this->alice->refresh()->email);

        // Someone else took the address in the meantime: the link fails safely.
        $this->customer('new@example.test');
        $this->get($url)->assertRedirect(config('api.frontends.web').'/account/profile?email_change=failed');
        $this->assertSame('alice@example.test', $this->alice->refresh()->email);

        // A link issued for an older email no longer applies once the email has changed.
        $old = ConfirmEmailChange::url($this->alice, 'another@example.test');
        $this->alice->forceFill(['email' => 'moved@example.test'])->save();
        $this->get($old)->assertRedirect(config('api.frontends.web').'/account/profile?email_change=failed');
        $this->assertSame('moved@example.test', $this->alice->refresh()->email);
    }

    public function test_an_email_change_link_cannot_be_pointed_at_an_admin_account(): void
    {
        $admin = $this->admin('super_admin');
        $url = URL::temporarySignedRoute('customer.email-change.confirm', now()->addHour(), [
            'user' => $admin->public_id, 'hash' => sha1($admin->email), 'email' => 'x@example.test',
        ]);

        $this->get($url)->assertForbidden();
        $this->assertNotSame('x@example.test', $admin->refresh()->email);
    }

    // --- profile photo -------------------------------------------------------------------------

    private function jpeg(int $w = 600, int $h = 400, string $name = 'me.jpg'): UploadedFile
    {
        return UploadedFile::fake()->image($name, $w, $h);
    }

    public function test_photo_upload_is_validated_reencoded_and_stored_privately(): void
    {
        $this->actingAsCustomer($this->alice);

        $this->post('/api/v1/me/photo', ['photo' => $this->jpeg(1200, 900)], ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonPath('data.has_photo', true);

        $media = MediaFile::query()->sole();
        $this->assertSame('private_media', $media->disk);
        $this->assertSame('private', $media->visibility->value);
        $this->assertSame('image/jpeg', $media->mime_type);
        $this->assertStringStartsWith('profile-photos/', $media->path);
        $this->assertStringEndsWith('.jpg', $media->path);
        $this->assertSame($this->alice->id, $media->uploaded_by_user_id);
        Storage::disk('private_media')->assertExists($media->path);

        [$w, $h, $type] = getimagesizefromstring(Storage::disk('private_media')->get($media->path));
        $this->assertSame([800, 800, IMAGETYPE_JPEG], [$w, $h, $type], 'cropped square and normalised');
        $this->assertSame($media->id, $this->alice->customerProfile()->first()->photo_media_file_id);
        $this->assertNull($media->publicUrl(), 'private files have no public URL');

        $response = $this->get('/api/v1/me/photo');
        $response->assertOk();
        $this->assertSame('image/jpeg', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->getJson('/api/v1/me')->assertJsonPath('data.has_photo', true);
        $this->assertStringNotContainsString($media->path, (string) $this->getJson('/api/v1/me')->getContent());
    }

    public function test_replacing_and_removing_the_photo_cleans_up_the_old_file(): void
    {
        $this->actingAsCustomer($this->alice);

        $this->post('/api/v1/me/photo', ['photo' => $this->jpeg()], ['Accept' => 'application/json'])->assertCreated();
        $first = MediaFile::query()->sole();

        $this->post('/api/v1/me/photo', ['photo' => UploadedFile::fake()->image('b.png', 500, 500)], ['Accept' => 'application/json'])->assertCreated();
        $second = MediaFile::query()->sole();
        $this->assertNotSame($first->id, $second->id);
        Storage::disk('private_media')->assertMissing($first->path);
        Storage::disk('private_media')->assertExists($second->path);

        $this->deleteJson('/api/v1/me/photo')->assertNoContent();
        $this->assertSame(0, MediaFile::query()->count());
        Storage::disk('private_media')->assertMissing($second->path);
        $this->getJson('/api/v1/me')->assertJsonPath('data.has_photo', false);
        $this->get('/api/v1/me/photo', ['Accept' => 'application/json'])->assertNotFound();
        $this->deleteJson('/api/v1/me/photo')->assertNoContent(); // idempotent
    }

    public function test_photo_upload_rejects_bad_files(): void
    {
        $this->actingAsCustomer($this->alice);
        $post = fn (?UploadedFile $file) => $this->post('/api/v1/me/photo', $file === null ? [] : ['photo' => $file], ['Accept' => 'application/json']);

        $post(null)->assertUnprocessable()->assertJsonValidationErrors(['photo']);
        $post(UploadedFile::fake()->createWithContent('evil.jpg', '<?php system($_GET["c"]); ?>'))->assertUnprocessable()->assertJsonValidationErrors(['photo']);
        $post(UploadedFile::fake()->createWithContent('notes.txt', 'just text'))->assertUnprocessable();
        $post(UploadedFile::fake()->image('anim.gif', 400, 400))->assertUnprocessable();           // wrong type
        $post(UploadedFile::fake()->image('wrongext.bmp', 400, 400))->assertUnprocessable();        // wrong type and extension
        $post(UploadedFile::fake()->create('huge.jpg', 3000, 'image/jpeg'))->assertUnprocessable(); // over 2 MB
        $post($this->jpeg(100, 100))->assertUnprocessable();                                        // too small
        $post($this->jpeg(5000, 300))->assertUnprocessable();                                       // too large on one side
        $post(UploadedFile::fake()->createWithContent('tiny.jpg', "\xFF\xD8\xFF\xE0 not really"))->assertUnprocessable(); // JPEG magic, not an image

        $this->assertSame(0, MediaFile::query()->count());
        $this->assertSame([], Storage::disk('private_media')->allFiles());
    }

    public function test_hidden_payloads_do_not_survive_reencoding(): void
    {
        $this->actingAsCustomer($this->alice);
        $image = $this->jpeg(500, 500); // keep the object alive: its temp file is deleted with it
        $polyglot = UploadedFile::fake()->createWithContent('polyglot.jpg', file_get_contents($image->getRealPath()).'<?php system("id"); ?>');

        $this->post('/api/v1/me/photo', ['photo' => $polyglot], ['Accept' => 'application/json'])->assertCreated();

        $stored = Storage::disk('private_media')->get(MediaFile::query()->sole()->path);
        $this->assertStringNotContainsString('<?php', $stored);
        $this->assertStringNotContainsString('system(', $stored);
    }

    public function test_one_customer_can_never_reach_anothers_photo(): void
    {
        $this->actingAsCustomer($this->alice);
        $this->post('/api/v1/me/photo', ['photo' => $this->jpeg()], ['Accept' => 'application/json'])->assertCreated();
        $alicesFile = MediaFile::query()->sole();

        $this->actingAsCustomer($this->bob);

        // Bob has no photo, whatever he asks for.
        $this->getJson('/api/v1/me/photo?customer='.$this->alice->public_id.'&id='.$alicesFile->public_id)->assertNotFound();
        $this->getJson('/api/v1/me')->assertJsonPath('data.has_photo', false);

        // Pointing his profile at Alice's file through the profile endpoint does nothing.
        $this->patchJson('/api/v1/me', ['photo_media_file_id' => $alicesFile->id, 'photo' => $alicesFile->public_id])->assertOk();
        $this->assertNull($this->bob->customerProfile()->first()->photo_media_file_id);

        // Deleting "his" photo leaves Alice's untouched.
        $this->deleteJson('/api/v1/me/photo?id='.$alicesFile->public_id)->assertNoContent();
        Storage::disk('private_media')->assertExists($alicesFile->path);
        $this->assertSame($alicesFile->id, $this->alice->customerProfile()->first()->photo_media_file_id);

        // There is no by-id route to probe.
        $this->getJson('/api/v1/me/photo/'.$alicesFile->public_id)->assertNotFound();
        $this->getJson('/api/v1/customers/'.$this->alice->public_id.'/photo')->assertNotFound();
    }

    // --- membership ------------------------------------------------------------------------------

    public function test_membership_shows_only_the_callers_own(): void
    {
        $this->actingAsCustomer($this->bob);
        $this->getJson('/api/v1/me/membership')->assertOk()->assertJsonPath('success', true)->assertJsonPath('data', null);

        $mine = $this->membershipFor($this->alice);
        $theirs = $this->membershipFor($this->bob);

        $this->actingAsCustomer($this->alice);
        $response = $this->getJson('/api/v1/me/membership?customer='.$this->bob->public_id.'&membership='.$theirs->public_id)->assertOk();

        $this->assertSame($mine->public_id, $response->json('data.id'));
        $this->assertSame($mine->membership_number, $response->json('data.membership_number'));
        $this->assertStringNotContainsString($theirs->membership_number, (string) $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/"(id|customer_id|membership_plan_id)":\s*\d+/', (string) $response->getContent());
    }

    public function test_membership_status_is_the_effective_status(): void
    {
        $this->actingAsCustomer($this->alice);

        $m = $this->membershipFor($this->alice);
        $this->getJson('/api/v1/me/membership')->assertJsonPath('data.status', 'active');

        $m->forceFill(['starts_at' => now()->subYear(), 'expires_at' => now()->subMinute()])->save(); // still marked active
        $this->getJson('/api/v1/me/membership')->assertJsonPath('data.status', 'expired')->assertJsonPath('data.days_remaining', 0);

        $m->forceFill(['status' => MembershipStatus::Suspended, 'starts_at' => now()->subDay(), 'expires_at' => now()->addYear()])->save();
        $this->getJson('/api/v1/me/membership')->assertJsonPath('data.status', 'suspended');
    }

    public function test_customers_cannot_change_membership_or_card_through_any_route(): void
    {
        $m = $this->membershipFor($this->alice);
        $this->actingAsCustomer($this->alice);

        foreach (['patchJson', 'putJson', 'postJson', 'deleteJson'] as $method) {
            $this->{$method}('/api/v1/me/membership', ['status' => 'active', 'expires_at' => '2099-01-01', 'membership_number' => 'X'])->assertStatus(405);
        }
        foreach (['patchJson', 'putJson', 'postJson', 'deleteJson'] as $method) {
            $this->{$method}('/api/v1/me/card', ['status' => 'active', 'card_number' => '1'])->assertStatus(405);
        }

        $fresh = $m->fresh();
        $this->assertSame($m->membership_number, $fresh->membership_number);
        $this->assertEquals($m->expires_at, $fresh->expires_at);
    }

    // --- digital card ----------------------------------------------------------------------------

    public function test_card_face_shows_only_what_a_card_needs(): void
    {
        $this->alice->customerProfile()->update(['first_name' => 'Alice', 'last_name' => 'Silva', 'address_line' => '12 Secret Lane', 'date_of_birth' => '1990-05-05']);
        $this->alice->forceFill(['phone' => '+94770000001'])->save();
        $m = $this->membershipFor($this->alice);
        $this->actingAsCustomer($this->alice);

        $response = $this->getJson('/api/v1/me/card')->assertOk();

        $this->assertSame([
            'holder_name' => 'Alice Silva',
            'membership_number' => $m->membership_number,
            'plan' => $m->plan->name,
            'status' => 'active',
            'expires_at' => $m->expires_at->toIso8601ZuluString(),
            'qr_available' => true,
            'organization' => $platform = [
                'name' => 'Ceylon Rewards', 'is_platform' => true,
                'primary_color' => '#DFB74A', 'secondary_color' => '#060608', 'logo_url' => null,
            ],
            'programme' => $platform,
        ], $response->json('data'));

        $body = (string) $response->getContent();
        foreach (['alice@example.test', '+94770000001', 'Secret Lane', '1990', 'credential', 'card_number'] as $private) {
            $this->assertStringNotContainsString($private, $body);
        }
    }

    public function test_card_is_empty_without_a_membership_and_never_shows_someone_elses(): void
    {
        $this->membershipFor($this->bob);
        $this->actingAsCustomer($this->alice);

        $this->getJson('/api/v1/me/card')->assertOk()->assertJsonPath('data', null);
        $this->postJson('/api/v1/me/card/qr')->assertNotFound();
        $this->assertSame(0, MembershipCard::query()->count());
    }

    public function test_qr_issues_a_credential_stored_only_as_a_hash(): void
    {
        $m = $this->membershipFor($this->alice);
        $this->actingAsCustomer($this->alice);

        $payload = $this->postJson('/api/v1/me/card/qr', ['membership_id' => 999, 'status' => 'blocked'])->assertOk()->json('data.qr_payload');

        $this->assertMatchesRegularExpression('~^'.preg_quote(rtrim((string) config('api.frontends.web'), '/'), '~').'/verify#[0-9a-f]{32}$~', $payload);
        $token = substr($payload, strpos($payload, '#') + 1);

        $card = MembershipCard::query()->sole();
        $this->assertSame($m->id, $card->membership_id);
        $this->assertSame(CardStatus::Active, $card->status);
        $this->assertSame(hash('sha256', $token), $card->credential_hash);
        $this->assertSame(substr($token, -4), $card->credential_hint);
        $this->assertDatabaseMissing('membership_cards', ['credential_hash' => $token]);
        $this->assertTrue(MembershipCardEvent::query()->where('event', CardEventType::Issued)->where('actor_user_id', $this->alice->id)->exists());
        $this->assertStringNotContainsString($token, (string) json_encode(MembershipCardEvent::query()->get()->toArray()));
    }

    public function test_showing_the_qr_again_replaces_the_credential(): void
    {
        $this->membershipFor($this->alice);
        $this->actingAsCustomer($this->alice);

        $first = $this->postJson('/api/v1/me/card/qr')->assertOk()->json('data.qr_payload');
        $firstHash = MembershipCard::query()->sole()->credential_hash;
        $second = $this->postJson('/api/v1/me/card/qr')->assertOk()->json('data.qr_payload');

        $this->assertNotSame($first, $second);
        $card = MembershipCard::query()->sole();
        $this->assertNotSame($firstHash, $card->credential_hash, 'the earlier QR no longer matches');
        $this->assertSame(1, MembershipCard::query()->count(), 'still one active card');
        $this->assertTrue(MembershipCardEvent::query()->where('event', CardEventType::CredentialRotated)->exists());
    }

    public function test_an_expired_member_gets_no_qr(): void
    {
        $m = $this->membershipFor($this->alice, ['status' => MembershipStatus::Expired, 'starts_at' => now()->subYear(), 'expires_at' => now()->subMonth()]);
        $this->actingAsCustomer($this->alice);

        $this->getJson('/api/v1/me/card')->assertOk()->assertJsonPath('data.status', 'expired')->assertJsonPath('data.qr_available', false)
            ->assertJsonPath('data.membership_number', $m->membership_number);
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'membership_not_active');
        $this->assertSame(0, MembershipCard::query()->count());
    }

    public function test_a_lapsed_but_still_active_membership_gets_no_qr(): void
    {
        $this->membershipFor($this->alice, ['status' => MembershipStatus::Active, 'starts_at' => now()->subYear(), 'expires_at' => now()->subHour()]);
        $this->actingAsCustomer($this->alice);

        $this->getJson('/api/v1/me/card')->assertJsonPath('data.status', 'expired')->assertJsonPath('data.qr_available', false);
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'membership_not_active');
    }

    public function test_a_suspended_member_loses_the_qr_immediately(): void
    {
        $m = $this->membershipFor($this->alice);
        $this->actingAsCustomer($this->alice);
        $this->postJson('/api/v1/me/card/qr')->assertOk();
        $hash = MembershipCard::query()->sole()->credential_hash;

        $m->forceFill(['status' => MembershipStatus::Suspended])->save();

        $this->getJson('/api/v1/me/card')->assertJsonPath('data.status', 'suspended')->assertJsonPath('data.qr_available', false);
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'membership_not_active');
        $this->assertSame($hash, MembershipCard::query()->sole()->credential_hash, 'a refused request changes nothing');
    }

    public function test_pending_and_cancelled_members_get_no_qr(): void
    {
        $this->actingAsCustomer($this->alice);

        foreach ([MembershipStatus::Pending, MembershipStatus::Cancelled] as $status) {
            Membership::query()->where('customer_id', $this->alice->id)->delete();
            $this->membershipFor($this->alice, ['status' => $status]);
            $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'membership_not_active');
        }
    }

    public function test_a_customer_cannot_revive_a_card_staff_blocked_or_marked_lost(): void
    {
        $m = $this->membershipFor($this->alice);
        $card = MembershipCard::factory()->blocked()->create(['membership_id' => $m->id]);
        $hash = $card->credential_hash;
        $this->actingAsCustomer($this->alice);

        $this->getJson('/api/v1/me/card')->assertJsonPath('data.qr_available', false);
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'card_not_active');

        $card->forceFill(['status' => CardStatus::Lost])->save();
        $this->postJson('/api/v1/me/card/qr')->assertStatus(409)->assertJsonPath('code', 'card_not_active');

        $this->assertSame($hash, $card->fresh()->credential_hash);
        $this->assertSame(1, MembershipCard::query()->count());
    }

    public function test_qr_endpoint_is_rate_limited_as_sensitive(): void
    {
        $this->membershipFor($this->alice);
        $this->actingAsCustomer($this->alice);

        $limit = (int) config('security.rate_limits.sensitive.per_user_per_minute');
        for ($i = 0; $i < $limit; $i++) {
            $this->postJson('/api/v1/me/card/qr')->assertOk();
        }

        $this->postJson('/api/v1/me/card/qr')->assertStatus(429)->assertJsonPath('code', 'rate_limited');
    }
}
