<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Modules\Communication\Models\ContactMessage;
use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Validation bypass attempts and mass-assignment protection on the endpoints that accept input. */
class InputHandlingTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        config(['security.rate_limits.sensitive.per_user_per_minute' => 1000, 'security.rate_limits.contact.per_ip_per_hour' => 1000, 'security.rate_limits.contact.per_ip_per_day' => 1000]);
    }

    // -- profile ---------------------------------------------------------------------

    public function test_profile_update_changes_only_whitelisted_fields(): void
    {
        $user = $this->customer('me@example.test');

        $this->actingAsCustomer($user)->patchJson('/api/v1/me', [
            'first_name' => 'Kamal', 'phone' => '+94771234567', 'district' => 'kandy', 'marketing_opt_in' => true,
            // None of these may take effect:
            'email' => 'attacker@example.test', 'type' => 'admin', 'status' => 'suspended', 'email_verified_at' => null,
            'password' => 'overwritten password 123', 'public_id' => 'ATTACKER', 'consent_version' => 'forged',
            'user_type' => 'admin', 'mfa_secret' => 'X', 'roles' => ['super_admin'],
        ])->assertOk()->assertJsonPath('data.first_name', 'Kamal')->assertJsonPath('data.district', 'kandy');

        $fresh = $user->fresh();
        $this->assertSame('me@example.test', $fresh->email);
        $this->assertSame('customer', $fresh->type->value);
        $this->assertSame('active', $fresh->status->value);
        $this->assertNotNull($fresh->email_verified_at);
        $this->assertTrue(Hash::check(self::PASSWORD, $fresh->password));
        $this->assertSame($user->public_id, $fresh->public_id);
        $this->assertNotSame('forged', $fresh->customerProfile->consent_version);
        $this->assertSame('+94771234567', $fresh->phone);
        $this->assertDatabaseCount('user_roles', 0);
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidProfiles(): array
    {
        return [
            'name is an array' => [['first_name' => ['x']], 'first_name'],
            'name with markup' => [['last_name' => '<img src=x onerror=alert(1)>'], 'last_name'],
            'name too long' => [['first_name' => str_repeat('x', 101)], 'first_name'],
            'empty name' => [['first_name' => ''], 'first_name'],
            'bad phone' => [['phone' => 'call me maybe'], 'phone'],
            'dob in the future' => [['date_of_birth' => '2999-01-01'], 'date_of_birth'],
            'dob wrong format' => [['date_of_birth' => '01/02/1990'], 'date_of_birth'],
            'dob child' => [['date_of_birth' => now()->subYears(5)->format('Y-m-d')], 'date_of_birth'],
            'dob before 1900' => [['date_of_birth' => '1850-01-01'], 'date_of_birth'],
            'address too long' => [['address_line' => str_repeat('a', 256)], 'address_line'],
            'unknown district' => [['district' => 'narnia'], 'district'],
            'district is an object' => [['district' => ['slug' => 'colombo']], 'district'],
            'marketing is text' => [['marketing_opt_in' => 'sure'], 'marketing_opt_in'],
        ];
    }

    /** @param  array<string, mixed>  $payload */
    #[DataProvider('invalidProfiles')]
    public function test_profile_update_validates_type_format_length_and_range(array $payload, string $field): void
    {
        $user = $this->customer('v@example.test');
        $snapshot = fn () => (array) DB::table('customer_profiles')->where('user_id', $user->id)->first(['first_name', 'last_name', 'date_of_birth', 'address_line', 'district_id']);
        $before = $snapshot();

        $this->actingAsCustomer($user)->patchJson('/api/v1/me', $payload)
            ->assertStatus(422)->assertJsonValidationErrorFor($field, 'errors');

        $this->assertSame($before, $snapshot(), 'a rejected request must change nothing');
    }

    public function test_malformed_json_is_a_400_problem_not_a_500(): void
    {
        $this->actingAsCustomer($this->customer('j@example.test'));

        $response = $this->call('PATCH', '/api/v1/me', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'], '{"first_name": ');

        $response->assertStatus(400);
        $this->assertSame('malformed_json', $response->json('code'));
        $this->assertStringNotContainsString('Exception', (string) $response->getContent());
    }

    // -- passwords -------------------------------------------------------------------

    public function test_changing_password_validates_everything_and_requires_the_current_one(): void
    {
        $user = $this->customer('pw@example.test');
        $cases = [
            'missing current' => [['password' => 'a brand new passphrase 42', 'password_confirmation' => 'a brand new passphrase 42'], 'current_password'],
            'wrong current' => [['current_password' => 'nope nope nope', 'password' => 'a brand new passphrase 42', 'password_confirmation' => 'a brand new passphrase 42'], 'current_password'],
            'too short' => [['current_password' => self::PASSWORD, 'password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'not confirmed' => [['current_password' => self::PASSWORD, 'password' => 'a brand new passphrase 42'], 'password'],
            'same as current' => [['current_password' => self::PASSWORD, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD], 'password'],
            'too long' => [['current_password' => self::PASSWORD, 'password' => str_repeat('a', 129), 'password_confirmation' => str_repeat('a', 129)], 'password'],
            'array' => [['current_password' => self::PASSWORD, 'password' => ['a'], 'password_confirmation' => ['a']], 'password'],
        ];

        foreach ($cases as $label => [$payload, $field]) {
            $this->actingAsCustomer($user)->putJson('/api/v1/me/password', $payload)
                ->assertStatus(422)->assertJsonValidationErrorFor($field, 'errors');
        }
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    // -- contact form ----------------------------------------------------------------

    public function test_contact_form_stores_only_validated_fields_and_a_hashed_ip(): void
    {
        $this->postJson('/api/v1/public/contact', [
            'name' => 'Visitor', 'email' => 'Visitor@Example.test', 'message' => 'I would like to become a partner.', 'kind' => 'partner_enquiry',
            'status' => 'replied', 'handled_by_user_id' => 1, 'public_id' => 'FORGED', 'ip_hash' => 'forged',
        ])->assertStatus(202)->assertExactJson(['success' => true, 'data' => ['received' => true]]);

        $message = ContactMessage::query()->sole();
        $this->assertSame('visitor@example.test', $message->email);
        $this->assertSame('new', $message->status->value, 'status cannot be set by the visitor');
        $this->assertNull($message->handled_by_user_id);
        $this->assertNotSame('FORGED', $message->public_id);
        $this->assertNotSame('forged', $message->ip_hash);
        $this->assertSame(hash_hmac('sha256', 'ip|127.0.0.1', (string) config('security.hash_key')), $message->ip_hash);
        $this->assertStringNotContainsString('127.0.0.1', (string) json_encode($message->toArray()));
    }

    /** @return array<string, array{array<string, mixed>, string}> */
    public static function invalidContacts(): array
    {
        return [
            'no name' => [['name' => ''], 'name'],
            'name too long' => [['name' => str_repeat('n', 151)], 'name'],
            'bad email' => [['email' => 'nope'], 'email'],
            'message too short' => [['message' => 'hi'], 'message'],
            'message too long' => [['message' => str_repeat('m', 5001)], 'message'],
            'bad kind' => [['kind' => 'complaint'], 'kind'],
            'bad phone' => [['phone' => '0771234567'], 'phone'],
            'subject too long' => [['subject' => str_repeat('s', 201)], 'subject'],
            'name is an array' => [['name' => ['a']], 'name'],
        ];
    }

    /** @param  array<string, mixed>  $override */
    #[DataProvider('invalidContacts')]
    public function test_contact_form_validation(array $override, string $field): void
    {
        $this->postJson('/api/v1/public/contact', $override + ['name' => 'Visitor', 'email' => 'v@example.test', 'message' => 'A perfectly fine message.'])
            ->assertStatus(422)->assertJsonValidationErrorFor($field, 'errors');

        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_contact_honeypot_gets_a_normal_looking_answer_but_stores_nothing(): void
    {
        $this->postJson('/api/v1/public/contact', ['name' => 'Bot', 'email' => 'bot@example.test', 'message' => 'Buy cheap watches now', 'website' => 'https://spam.example'])
            ->assertStatus(202)->assertExactJson(['success' => true, 'data' => ['received' => true]]);

        $this->assertSame(0, ContactMessage::query()->count());
    }

    // -- models ----------------------------------------------------------------------

    public function test_the_user_model_refuses_mass_assignment_of_privileged_columns(): void
    {
        foreach (['type', 'status', 'public_id', 'email_verified_at', 'remember_token', 'last_login_at', 'id'] as $column) {
            $this->assertThrows(fn () => (new User)->fill([$column => 'x']), MassAssignmentException::class);
        }

        $this->assertThrows(fn () => (new CustomerProfile)->fill(['user_id' => 1]), MassAssignmentException::class);
        $this->assertThrows(fn () => (new CustomerProfile)->fill(['user_type' => 'admin']), MassAssignmentException::class);
    }

    public function test_privileged_admin_input_is_validated_and_bounded(): void
    {
        $super = $this->admin('super_admin');
        $good = ['email' => 'valid@example.test', 'password' => 'a long enough passphrase', 'display_name' => 'Valid', 'roles' => ['content_manager']];
        $bad = [
            'duplicate email' => [['email' => $super->email], 'email'],
            'weak password' => [['password' => 'short'], 'password'],
            'no roles' => [['roles' => []], 'roles'],
            'unknown role' => [['roles' => ['wizard']], 'roles.0'],
            'roles not an array' => [['roles' => 'super_admin'], 'roles'],
            'too many roles' => [['roles' => ['admin', 'content_manager', 'super_admin', 'a', 'b', 'c']], 'roles'],
            'duplicate roles' => [['roles' => ['admin', 'admin']], 'roles.0'],
            'missing name' => [['display_name' => ''], 'display_name'],
        ];

        foreach ($bad as $label => [$override, $field]) {
            $this->actingAsAdmin($super)->postJson('/api/v1/admin/users', $override + $good)
                ->assertStatus(422)->assertJsonValidationErrorFor($field, 'errors');
        }
        $this->assertDatabaseMissing('users', ['email' => 'valid@example.test']);
    }

    public function test_validation_runs_after_authorization_so_unauthorised_callers_learn_nothing(): void
    {
        $content = $this->admin('content_manager');

        // An invalid payload from someone who may not use the endpoint is a 403, never a 422.
        $this->actingAsAdmin($content)->postJson('/api/v1/admin/users', ['email' => 'not-an-email'])->assertForbidden();
        $this->actingAsAdmin($content)->putJson('/api/v1/admin/users/'.$this->admin('admin')->public_id.'/roles', ['roles' => 'nonsense'])->assertForbidden();
    }

    public function test_unknown_routes_and_methods_return_problems_without_internals(): void
    {
        $this->getJson('/api/v1/admin/everything')->assertNotFound()->assertJsonMissingPath('trace')->assertJsonMissingPath('exception');
        $this->deleteJson('/api/v1/auth/login')->assertStatus(405)->assertJsonPath('code', 'method_not_allowed');
        $this->getJson('/api/auth/login')->assertNotFound(); // no unversioned API
    }
}
