<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneProof;
use App\Shared\Sms\SmsSender;
use App\Shared\Sms\TextLkSmsSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class PhoneOtpLoginTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    /** @var list<array{string, string}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        config([
            'security.rate_limits.otp.per_phone_per_hour' => 1000,
            'security.rate_limits.otp.per_ip_per_hour' => 1000,
            'security.rate_limits.otp.verify_per_phone_per_minute' => 1000,
            'security.otp.resend_cooldown_seconds' => 0,
        ]);

        $this->sent = [];
        $test = $this;
        $this->app->instance(SmsSender::class, new class($test) implements SmsSender
        {
            public function __construct(private PhoneOtpLoginTest $test) {}

            public function send(string $phone, string $message): void
            {
                $this->test->record($phone, $message);
            }
        });
    }

    public function record(string $phone, string $message): void
    {
        $this->sent[] = [$phone, $message];
    }

    private function phoneUser(string $phone = '+94771234567'): User
    {
        $user = $this->customer('phone@example.test');
        $user->forceFill(['phone' => $phone])->save();

        return $user;
    }

    private function lastCode(): string
    {
        preg_match('/\b(\d{6})\b/', end($this->sent)[1], $m);

        return $m[1];
    }

    public function test_remember_me_sets_a_30_day_cookie(): void
    {
        $this->phoneUser();
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '0771234567'])->assertStatus(202);

        $response = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '0771234567', 'code' => $this->lastCode(), 'remember' => true])
            ->assertOk();

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($c) => str_starts_with($c->getName(), 'remember_customer_'));
        $this->assertNotNull($cookie);
        $this->assertEqualsWithDelta(now()->addDays(30)->timestamp, $cookie->getExpiresTime(), 60);
    }

    public function test_code_is_sent_and_logs_the_customer_in(): void
    {
        $user = $this->phoneUser();

        $this->postJson('/api/v1/auth/otp/request', ['phone' => '0771234567'])
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'otp_sent');
        $this->assertSame('+94771234567', $this->sent[0][0]);

        $response = $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94 77 123 4567', 'code' => $this->lastCode()])
            ->assertOk()
            ->assertJsonPath('data.id', $user->public_id);

        $this->browser($this->cookiesFrom($response))->getJson('/api/v1/me')->assertOk();
        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_unknown_number_gets_the_same_answer_and_no_sms(): void
    {
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '+94700000000'])
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'otp_sent');

        $this->assertSame([], $this->sent);
    }

    public function test_wrong_code_fails_and_a_code_cannot_be_reused(): void
    {
        $this->phoneUser();
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '+94771234567'])->assertStatus(202);
        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94771234567', 'code' => $wrong])
            ->assertStatus(401)->assertJsonPath('code', 'invalid_otp');

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94771234567', 'code' => $code])->assertOk();
        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94771234567', 'code' => $code])->assertStatus(401);
    }

    public function test_code_dies_after_too_many_wrong_guesses(): void
    {
        $this->phoneUser();
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '+94771234567'])->assertStatus(202);
        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        foreach (range(1, (int) config('security.otp.max_attempts')) as $_) {
            $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94771234567', 'code' => $wrong])->assertStatus(401);
        }

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94771234567', 'code' => $code])->assertStatus(401);
    }

    public function test_expired_code_is_rejected(): void
    {
        $this->phoneUser();
        $this->postJson('/api/v1/auth/otp/request', ['phone' => '+94771234567'])->assertStatus(202);
        $code = $this->lastCode();

        $this->travel(10)->minutes();

        $this->postJson('/api/v1/auth/otp/verify', ['phone' => '+94771234567', 'code' => $code])->assertStatus(401);
    }

    public function test_registration_requires_a_mobile_number(): void
    {
        $payload = $this->registrationPayload();
        unset($payload['phone']);

        $this->postJson('/api/v1/auth/register', $payload)->assertStatus(422)->assertJsonValidationErrors('phone');
    }

    public function test_registration_accepts_local_format_and_stores_e164(): void
    {
        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['phone' => '077 123 4568']))->assertStatus(202);

        $this->assertSame('+94771234568', User::query()->where('email', 'nimal@example.test')->value('phone'));
    }

    public function test_a_number_is_confirmed_by_sms_before_registering(): void
    {
        $this->postJson('/api/v1/auth/phone/request', ['phone' => '077 123 4569'])
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'otp_sent');
        $this->assertSame('+94771234569', $this->sent[0][0]);

        $token = $this->postJson('/api/v1/auth/phone/verify', ['phone' => '+94771234569', 'code' => $this->lastCode()])
            ->assertOk()
            ->json('data.phone_verification_token');

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['phone' => '+94771234569', 'phone_verification_token' => $token]))
            ->assertStatus(202);

        $user = User::query()->where('email', 'nimal@example.test')->firstOrFail();
        $this->assertSame('+94771234569', $user->phone);
        $this->assertNotNull($user->phone_verified_at, 'a number confirmed by SMS is stored as verified');
    }

    public function test_a_wrong_code_gives_no_proof(): void
    {
        $this->postJson('/api/v1/auth/phone/request', ['phone' => '+94771234569'])->assertStatus(202);
        $wrong = $this->lastCode() === '000000' ? '111111' : '000000';

        $this->postJson('/api/v1/auth/phone/verify', ['phone' => '+94771234569', 'code' => $wrong])
            ->assertStatus(401)
            ->assertJsonMissingPath('data.phone_verification_token');
    }

    public function test_registration_needs_a_proof_for_that_exact_number(): void
    {
        $payload = $this->registrationPayload(['phone' => '+94771234569']);

        $none = $payload;
        unset($none['phone_verification_token']);
        $this->postJson('/api/v1/auth/register', $none)->assertStatus(422)->assertJsonValidationErrors('phone_verification_token');

        $forged = $this->registrationPayload(['phone' => '+94771234569', 'phone_verification_token' => 'abc.def']);
        $this->postJson('/api/v1/auth/register', $forged)->assertStatus(422)->assertJsonValidationErrors('phone_verification_token');

        // A real proof for a different number does not carry over.
        $other = $this->registrationPayload(['phone' => '+94771234569', 'phone_verification_token' => PhoneProof::issue('+94771230000')]);
        $this->postJson('/api/v1/auth/register', $other)->assertStatus(422)->assertJsonValidationErrors('phone_verification_token');

        $this->assertSame(0, User::query()->where('email', 'nimal@example.test')->count());
    }

    public function test_an_expired_proof_is_refused(): void
    {
        $token = PhoneProof::issue('+94771234569');

        $this->travel(20)->minutes();

        $this->postJson('/api/v1/auth/register', $this->registrationPayload(['phone' => '+94771234569', 'phone_verification_token' => $token]))
            ->assertStatus(422)->assertJsonValidationErrors('phone_verification_token');
    }

    public function test_registration_stores_the_live_selfie_as_the_verification_photo_not_the_profile_photo(): void
    {
        Storage::fake('private_media');
        config(['security.registration.require_photo' => true]);

        $this->post(
            '/api/v1/auth/register',
            $this->registrationPayload() + ['photo' => UploadedFile::fake()->image('selfie.jpg', 600, 600)],
            ['Accept' => 'application/json'],
        )->assertStatus(202);

        $user = User::query()->where('email', 'nimal@example.test')->firstOrFail();
        $this->assertNotNull($user->customerProfile->verification_photo_media_file_id);
        $this->assertNull($user->customerProfile->photo_media_file_id, 'the selfie is never the profile picture');
    }

    public function test_registration_needs_a_selfie_when_required(): void
    {
        config(['security.registration.require_photo' => true]);

        $this->postJson('/api/v1/auth/register', $this->registrationPayload())
            ->assertStatus(422)
            ->assertJsonValidationErrors('photo');

        $notAnImage = UploadedFile::fake()->createWithContent('selfie.jpg', 'not an image');
        $this->post('/api/v1/auth/register', $this->registrationPayload() + ['photo' => $notAnImage], ['Accept' => 'application/json'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('photo');

        $this->assertSame(0, User::query()->where('email', 'nimal@example.test')->count());
    }

    public function test_textlk_sender_posts_the_documented_request(): void
    {
        Http::fake(['app.text.lk/*' => Http::response(['status' => 'success'])]);

        (new TextLkSmsSender('https://app.text.lk/api/v3', 'tok', 'CeylonRwds'))
            ->send('+94771234567', 'hello');

        Http::assertSent(fn ($r) => $r->url() === 'https://app.text.lk/api/v3/sms/send'
            && $r->hasHeader('Authorization', 'Bearer tok')
            && $r['recipient'] === '94771234567'
            && $r['sender_id'] === 'CeylonRwds'
            && $r['message'] === 'hello');
    }
}
