<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Cards\Support\VerificationUrls;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Public card verification (QR and NFC). Verdicts, what each one reveals, abuse
 * protection, and what is logged.
 */
class CardVerificationApiTest extends TestCase
{
    use RefreshDatabase;

    private const IP = '203.0.113.50';

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('private_media');
        $this->member = User::factory()->customer()->create(['email' => 'nimal.secret@example.test', 'phone' => '+94771112223']);
        $this->member->customerProfile->update([
            'first_name' => 'Nimal', 'last_name' => 'Perera', 'address_line' => '12 Private Lane', 'date_of_birth' => '1988-04-02',
        ]);
    }

    /** @return array{0: Membership, 1: MembershipCard, 2: string} */
    private function card(array $membership = [], CardStatus $status = CardStatus::Active, ?User $owner = null): array
    {
        $m = Membership::factory()->create(['customer_id' => ($owner ?? $this->member)->id] + $membership);
        $credential = CardCredentials::generate();
        $card = MembershipCard::factory()->physical()->create([
            'membership_id' => $m->id, 'credential_hash' => $credential['hash'], 'credential_hint' => $credential['hint'],
            'status' => $status, 'activated_at' => $status === CardStatus::Pending ? null : now(),
        ]);

        return [$m, $card, $credential['token']];
    }

    private function scan(string $token, string $ip = self::IP, ?string $via = null): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/v1/verify', ['token' => $token] + ($via === null ? [] : ['via' => $via]));
    }

    private function assertNoMemberData(TestResponse $response): void
    {
        $response->assertOk()->assertJsonPath('data.member', null);
        $body = (string) $response->getContent();
        foreach (['Nimal', 'Perera', 'nimal.secret', '+94771112223', 'Private Lane', '1988', 'CRM-'] as $private) {
            $this->assertStringNotContainsString($private, $body, "a non-ACTIVE verdict must not reveal {$private}");
        }
    }

    // --- membership profile (signed-in only) -------------------------------------------------------

    public function test_membership_profile_needs_a_signed_in_user(): void
    {
        [, , $token] = $this->card();

        $this->postJson('/api/v1/verify/profile', ['token' => $token])->assertUnauthorized();
    }

    public function test_signed_in_user_gets_the_allowlisted_profile_for_an_active_card(): void
    {
        [$m, , $token] = $this->card();

        $response = $this->actingAs(User::factory()->customer()->create(), 'customer')
            ->postJson('/api/v1/verify/profile', ['token' => $token])->assertOk()
            ->assertJsonPath('data.result', 'active')
            ->assertJsonPath('data.profile.name', 'Nimal Perera')
            ->assertJsonPath('data.profile.membership_number', $m->membership_number)
            ->assertJsonPath('data.profile.expires_at', $m->expires_at->toIso8601ZuluString());

        $this->assertSame(['name', 'membership_number', 'status', 'plan', 'organization', 'member_since', 'expires_at', 'photo_url'], array_keys($response->json('data.profile')));
        $body = (string) $response->getContent();
        foreach (['nimal.secret', '+94771112223', 'Private Lane', '1988', $token] as $private) {
            $this->assertStringNotContainsString($private, $body, "must not expose {$private}");
        }
        $this->assertDatabaseHas('verification_logs', ['result' => 'valid']);
    }

    public function test_membership_profile_reveals_nothing_for_a_non_active_card(): void
    {
        [, , $token] = $this->card(['status' => MembershipStatus::Expired, 'starts_at' => now()->subYear(), 'expires_at' => now()->subDay()]);

        $response = $this->actingAs(User::factory()->customer()->create(), 'customer')
            ->postJson('/api/v1/verify/profile', ['token' => $token])->assertOk()
            ->assertJsonPath('data.result', 'expired')->assertJsonPath('data.profile', null);
        $this->assertStringNotContainsString('Nimal', (string) $response->getContent());
    }

    // --- the five verdicts -----------------------------------------------------------------------

    public function test_a_valid_active_card_shows_exactly_the_member_details_a_partner_needs(): void
    {
        [$m, , $token] = $this->card();

        $response = $this->scan($token)->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.result', 'active')
            ->assertJsonPath('data.valid', true)
            ->assertJsonPath('data.headline', 'ACTIVE')
            ->assertJsonPath('data.member.name', 'Nimal Perera')
            ->assertJsonPath('data.member.membership_number', $m->membership_number)
            ->assertJsonPath('data.member.status', 'ACTIVE')
            ->assertJsonPath('data.member.expires_at', $m->expires_at->toIso8601ZuluString())
            ->assertJsonPath('data.member.photo_url', null);

        $this->assertSame(['result', 'valid', 'headline', 'member'], array_keys($response->json('data')));
        $this->assertSame(['name', 'membership_number', 'status', 'expires_at', 'photo_url'], array_keys($response->json('data.member')));

        $body = (string) $response->getContent();
        foreach (['nimal.secret', '+94771112223', 'Private Lane', '1988', 'credential', $token, 'card_number'] as $private) {
            $this->assertStringNotContainsString($private, $body, "must not expose {$private}");
        }
        $this->assertDoesNotMatchRegularExpression('/"[a-z_]*id":\s*\d+/', $body, 'no numeric internal ids');
    }

    public function test_an_expired_membership_says_so_and_reveals_nothing_about_the_member(): void
    {
        [, , $stored] = $this->card(['status' => MembershipStatus::Expired, 'starts_at' => now()->subYear(), 'expires_at' => now()->subDay()]);
        $other = User::factory()->customer()->create();
        [, , $lapsed] = $this->card(['status' => MembershipStatus::Active, 'starts_at' => now()->subYear(), 'expires_at' => now()->subSecond()], CardStatus::Active, $other);

        foreach ([$stored, $lapsed] as $token) {
            $response = $this->scan($token)->assertJsonPath('data.result', 'expired')->assertJsonPath('data.valid', false)->assertJsonPath('data.headline', 'MEMBERSHIP EXPIRED');
            $this->assertNoMemberData($response);
        }
    }

    public function test_a_suspended_membership_says_so_and_reveals_nothing(): void
    {
        [, , $token] = $this->card(['status' => MembershipStatus::Suspended]);

        $response = $this->scan($token)->assertJsonPath('data.result', 'suspended')->assertJsonPath('data.valid', false)->assertJsonPath('data.headline', 'MEMBERSHIP SUSPENDED');

        $this->assertNoMemberData($response);
    }

    public function test_blocked_lost_replaced_and_unactivated_cards_are_card_invalid(): void
    {
        foreach ([CardStatus::Blocked, CardStatus::Lost, CardStatus::Pending] as $i => $status) {
            [, , $token] = $this->card([], $status, User::factory()->customer()->create());

            $response = $this->scan($token)->assertJsonPath('data.result', 'card_invalid')->assertJsonPath('data.valid', false)->assertJsonPath('data.headline', 'CARD INVALID');
            $this->assertNoMemberData($response);
        }

        // A REPLACED card needs its successor (database rule), so build it the real way.
        [$m, $old, $oldToken] = $this->card([], CardStatus::Active, User::factory()->customer()->create());
        $new = MembershipCard::factory()->physical()->create(['membership_id' => $m->id, 'status' => CardStatus::Pending]);
        $old->forceFill(['status' => CardStatus::Replaced, 'replaced_by_card_id' => $new->id])->save();
        $this->assertNoMemberData($this->scan($oldToken)->assertJsonPath('data.headline', 'CARD INVALID'));
    }

    public function test_a_good_card_on_a_pending_or_cancelled_membership_is_invalid(): void
    {
        foreach ([MembershipStatus::Pending, MembershipStatus::Cancelled] as $status) {
            [, , $token] = $this->card(['status' => $status], CardStatus::Active, User::factory()->customer()->create());

            $response = $this->scan($token)->assertJsonPath('data.result', 'invalid')->assertJsonPath('data.headline', 'VERIFICATION INVALID');
            $this->assertNoMemberData($response);
        }
    }

    public function test_a_suspended_or_erased_customer_account_does_not_pass_even_with_an_active_membership(): void
    {
        [, , $token] = $this->card();

        $this->member->forceFill(['status' => UserStatus::Suspended])->save();
        $this->assertNoMemberData($this->scan($token)->assertJsonPath('data.result', 'suspended'));

        $this->member->forceFill(['status' => UserStatus::Anonymized])->save();
        $this->assertNoMemberData($this->scan($token)->assertJsonPath('data.result', 'invalid'));

        $this->member->forceFill(['status' => UserStatus::Active])->save();
        $this->scan($token)->assertJsonPath('data.result', 'active');
    }

    public function test_a_membership_that_has_not_started_is_invalid(): void
    {
        [, , $token] = $this->card(['starts_at' => now()->addDay(), 'expires_at' => now()->addMonths(7)]);

        $this->assertNoMemberData($this->scan($token)->assertJsonPath('data.result', 'invalid'));
    }

    public function test_unknown_malformed_and_hostile_tokens_all_get_the_same_answer(): void
    {
        $unknown = bin2hex(random_bytes(16));
        $answers = [];

        foreach ([$unknown, 'short', str_repeat('a', 31), str_repeat('g', 32), strtoupper($unknown), $unknown.'00', "' OR 1=1 --", '../../etc/passwd', '<script>alert(1)</script>', str_repeat('a', 200)] as $i => $token) {
            $response = $this->scan($token, '198.51.100.'.($i + 1))->assertOk();
            $answers[] = $response->json('data');
        }

        foreach ($answers as $answer) {
            $this->assertSame(['result' => 'invalid', 'valid' => false, 'headline' => 'VERIFICATION INVALID', 'member' => null], $answer, 'unknown and malformed cannot be told apart');
        }
    }

    // --- NFC and the verification address ----------------------------------------------------------

    public function test_qr_and_nfc_resolve_to_the_same_verdict_and_are_logged_by_channel(): void
    {
        [, $card, $token] = $this->card();

        $qr = $this->scan($token)->json('data');
        $nfc = $this->scan($token, self::IP, 'nfc')->json('data');

        $this->assertSame($qr, $nfc);
        $this->assertSame(['qr', 'nfc'], VerificationLog::query()->orderBy('id')->get()->map(fn ($l) => $l->channel->value)->all());
        $this->assertSame([$card->id, $card->id], VerificationLog::query()->pluck('membership_card_id')->all());
    }

    public function test_the_card_address_carries_only_a_random_token_in_the_fragment(): void
    {
        $token = CardCredentials::generate()['token'];
        $web = rtrim((string) config('api.frontends.web'), '/');

        $this->assertSame("{$web}/verify#{$token}", VerificationUrls::qr($token));
        $this->assertSame("{$web}/verify?via=nfc#{$token}", VerificationUrls::nfc($token));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $token);

        // Same-card tokens are never derived from anything about the member or the card.
        [$m, $card, $real] = $this->card();
        foreach ([$m->membership_number, $card->card_number, $this->member->email, (string) $m->id, $m->public_id] as $guessable) {
            $this->assertNotSame(hash('sha256', $guessable), $card->credential_hash);
            $this->assertStringNotContainsString($guessable, VerificationUrls::qr($real));
        }
    }

    public function test_every_new_credential_is_unique_and_has_enough_entropy(): void
    {
        $tokens = array_map(fn () => CardCredentials::generate()['token'], range(1, 500));

        $this->assertCount(500, array_unique($tokens));
        foreach ($tokens as $token) {
            $this->assertSame(32, strlen($token));
        }
        $this->assertCount(16, array_unique(array_map(fn ($t) => $t[0], $tokens)), 'all 16 hex digits occur in the first position');
    }

    // --- changes take effect on the very next scan --------------------------------------------------

    public function test_status_changes_are_effective_immediately(): void
    {
        [$m, $card, $token] = $this->card();
        $this->scan($token)->assertJsonPath('data.result', 'active');

        $card->forceFill(['status' => CardStatus::Blocked])->save();
        $this->scan($token)->assertJsonPath('data.result', 'card_invalid');
        $card->forceFill(['status' => CardStatus::Active])->save();
        $this->scan($token)->assertJsonPath('data.result', 'active');

        $m->forceFill(['status' => MembershipStatus::Suspended])->save();
        $this->scan($token)->assertJsonPath('data.result', 'suspended');
        $m->forceFill(['status' => MembershipStatus::Active])->save();
        $this->scan($token)->assertJsonPath('data.result', 'active');

        $this->travelTo($m->expires_at);
        $this->scan($token)->assertJsonPath('data.result', 'expired');
    }

    // --- brute force, enumeration and rate limits ----------------------------------------------------

    public function test_repeated_wrong_tokens_lock_the_client_out_for_a_while(): void
    {
        $limit = (int) config('security.rate_limits.card_verify.invalid_per_window');

        for ($i = 0; $i < $limit; $i++) {
            $this->scan(bin2hex(random_bytes(16)))->assertOk();
        }

        $locked = $this->scan(bin2hex(random_bytes(16)))->assertStatus(429)->assertJsonPath('code', 'rate_limited')->assertJsonPath('success', false);
        $this->assertGreaterThan(0, (int) $locked->headers->get('Retry-After'));

        // Even a genuine card is refused while the client is locked out...
        [, , $good] = $this->card();
        $this->scan($good)->assertStatus(429);

        // ...but other clients are not affected.
        $this->scan($good, '198.51.100.99')->assertOk()->assertJsonPath('data.result', 'active');
    }

    public function test_the_lockout_expires(): void
    {
        $limit = (int) config('security.rate_limits.card_verify.invalid_per_window');
        for ($i = 0; $i < $limit; $i++) {
            $this->scan('nope')->assertOk();
        }
        $this->scan('nope')->assertStatus(429);

        $this->travelTo(now()->addSeconds((int) config('security.rate_limits.card_verify.window_seconds') + 1));

        $this->scan('nope')->assertOk();
    }

    public function test_real_cards_in_normal_use_never_trigger_the_guessing_lockout(): void
    {
        [, , $active] = $this->card();
        [, , $expired] = $this->card(['status' => MembershipStatus::Expired, 'starts_at' => now()->subYear(), 'expires_at' => now()->subDay()], CardStatus::Active, User::factory()->customer()->create());
        [, , $blocked] = $this->card([], CardStatus::Blocked, User::factory()->customer()->create());

        for ($i = 0; $i < 9; $i++) {
            foreach ([$active, $expired, $blocked] as $token) {
                $this->scan($token)->assertOk();
            }
        }
        $this->scan($active)->assertOk()->assertJsonPath('data.result', 'active');
    }

    public function test_the_request_rate_limit_applies_even_to_valid_cards(): void
    {
        [, , $token] = $this->card();
        $perMinute = (int) config('security.rate_limits.card_verify.per_ip_per_minute');

        for ($i = 0; $i < $perMinute; $i++) {
            $this->scan($token)->assertOk();
        }

        $this->scan($token)->assertStatus(429)->assertJsonPath('code', 'rate_limited');
    }

    public function test_a_lockout_is_logged_once_not_once_per_request(): void
    {
        $limit = (int) config('security.rate_limits.card_verify.invalid_per_window');
        for ($i = 0; $i < $limit; $i++) {
            $this->scan('nope');
        }

        foreach (range(1, 6) as $_) {
            $this->scan('nope')->assertStatus(429);
        }

        $this->assertSame(1, VerificationLog::query()->where('result', 'rate_limited')->count(), 'an attacker cannot flood the log table');
    }

    public function test_rate_limits_are_per_client_address(): void
    {
        $perMinute = (int) config('security.rate_limits.card_verify.per_ip_per_minute');
        [, , $token] = $this->card();
        for ($i = 0; $i <= $perMinute; $i++) {
            $this->scan($token, '192.0.2.10');
        }

        $this->scan($token, '192.0.2.10')->assertStatus(429);
        $this->scan($token, '192.0.2.11')->assertOk();
    }

    // --- request handling ------------------------------------------------------------------------------

    public function test_input_is_validated_and_the_endpoint_is_post_only(): void
    {
        $post = fn (array $body) => $this->withServerVariables(['REMOTE_ADDR' => self::IP])->postJson('/api/v1/verify', $body);

        $post([])->assertUnprocessable()->assertJsonValidationErrors(['token']);
        $post(['token' => ['a']])->assertUnprocessable();
        $post(['token' => str_repeat('a', 201)])->assertUnprocessable();
        $post(['token' => 'abc', 'via' => 'manual'])->assertUnprocessable()->assertJsonValidationErrors(['via']);
        $post(['token' => 'abc', 'via' => 'nfc', 'membership_id' => 1, 'status' => 'valid'])->assertOk();

        $this->getJson('/api/v1/verify?token=abc')->assertStatus(405);
    }

    public function test_responses_are_never_cached_and_start_no_session(): void
    {
        [, , $token] = $this->card();

        $response = $this->scan($token)->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertCount(0, $response->headers->getCookies(), 'no cookie, no session');
        $this->assertNotNull($response->headers->get('X-Request-Id'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    // --- logging ----------------------------------------------------------------------------------------

    public function test_every_attempt_is_logged_with_minimal_metadata_and_no_secrets(): void
    {
        [, $card, $token] = $this->card();

        $this->scan($token);
        $this->scan('garbage');
        $this->scan(bin2hex(random_bytes(16)));

        $logs = VerificationLog::query()->orderBy('id')->get();
        $this->assertSame(['valid', 'malformed', 'not_found'], $logs->map(fn ($l) => $l->result->value)->all());
        $this->assertSame([$card->id, null, null], $logs->pluck('membership_card_id')->all());
        $this->assertTrue($logs->every(fn ($l) => $l->verified_at !== null));

        $dump = json_encode($logs->toArray());
        $this->assertStringNotContainsString($token, $dump);
        $this->assertStringNotContainsString('garbage', $dump);
        $this->assertStringNotContainsString(self::IP, $dump);
        $this->assertSame(64, strlen($logs[0]->ip_hash));
        $this->assertSame(['id', 'membership_card_id', 'partner_id', 'partner_location_id', 'channel', 'result', 'ip_hash', 'verified_at'], array_keys($logs[0]->getAttributes()));
    }

    public function test_the_stored_credential_is_only_a_hash(): void
    {
        [, $card, $token] = $this->card();

        $this->assertNotSame($token, $card->credential_hash);
        $this->assertSame(hash('sha256', $token), $card->credential_hash);
        $this->assertDatabaseMissing('membership_cards', ['credential_hash' => $token]);
        $this->assertArrayNotHasKey('credential_hash', $card->toArray(), 'hidden from serialisation');
    }

    // --- the member photo ---------------------------------------------------------------------------------

    private function withPhoto(): MediaFile
    {
        Storage::disk('private_media')->put('verification-photos/p.jpg', 'JPEGBYTES');
        $file = MediaFile::factory()->private()->create(['path' => 'verification-photos/p.jpg']);
        $this->member->customerProfile->forceFill(['verification_photo_media_file_id' => $file->id])->save();

        return $file;
    }

    public function test_an_active_verdict_includes_a_short_lived_signed_photo_link(): void
    {
        $file = $this->withPhoto();
        [, , $token] = $this->card();

        $url = $this->scan($token)->assertOk()->json('data.member.photo_url');

        $this->assertStringContainsString('/api/v1/verify/photo/'.$file->public_id, $url);
        $this->assertStringContainsString('signature=', $url);
        $this->assertStringContainsString('expires=', $url);

        $photo = $this->get($url);
        $photo->assertOk();
        $this->assertSame('image/jpeg', $photo->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $photo->headers->get('Cache-Control'));
    }

    public function test_photo_links_cannot_be_forged_extended_or_reused_for_other_files(): void
    {
        $file = $this->withPhoto();
        [, , $token] = $this->card();
        $url = $this->scan($token)->json('data.member.photo_url');

        $this->get(preg_replace('/signature=[^&]+/', 'signature=forged', $url))->assertForbidden();
        $this->get(str_replace($file->public_id, MediaFile::factory()->private()->create()->public_id, $url))->assertForbidden();
        $this->get('/api/v1/verify/photo/'.$file->public_id)->assertForbidden();

        $this->travelTo(now()->addMinutes(3));
        $this->get($url)->assertForbidden();
    }

    public function test_only_current_profile_photos_are_reachable_even_with_a_valid_signature(): void
    {
        $file = $this->withPhoto();
        $stranger = MediaFile::factory()->private()->create(['path' => 'private/other-secret.jpg']);
        Storage::disk('private_media')->put('private/other-secret.jpg', 'SECRET');
        $sign = fn (MediaFile $f) => URL::temporarySignedRoute('verify.photo', now()->addMinute(), ['media' => $f->public_id]);

        $this->get($sign($stranger))->assertNotFound(); // a signed link to a file that is nobody's profile photo

        $this->member->customerProfile->forceFill(['verification_photo_media_file_id' => null])->save();
        $this->get($sign($file))->assertNotFound(); // removed photo stops working at once
    }

    public function test_a_scan_never_shows_the_members_chosen_profile_picture(): void
    {
        Storage::disk('private_media')->put('profile-photos/p.jpg', 'JPEGBYTES');
        $file = MediaFile::factory()->private()->create(['path' => 'profile-photos/p.jpg']);
        $this->member->customerProfile->forceFill(['photo_media_file_id' => $file->id])->save();
        [, , $token] = $this->card();

        $this->scan($token)->assertOk()->assertJsonPath('data.member.photo_url', null);
    }

    public function test_non_active_verdicts_never_include_a_photo(): void
    {
        $this->withPhoto();
        [, , $token] = $this->card(['status' => MembershipStatus::Suspended]);

        $response = $this->scan($token);

        $this->assertNoMemberData($response);
        $this->assertStringNotContainsString('photo', (string) $response->getContent().'x', 'no photo link outside ACTIVE');
    }
}
