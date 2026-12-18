<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Actions\CreateOrganization;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Staff can create a customer with the registration details, minus the SMS check; the ID is generated. */
class AdminCreateCustomerTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return $override + [
            'first_name' => 'Nimal',
            'last_name' => 'Perera',
            'email' => 'Nimal.Perera@Example.test',
            'phone' => '+94771234567',
            'password' => 'a temporary long passphrase 7',
            'marketing_opt_in' => true,
            'terms_accepted' => true,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_creates_an_active_customer_with_a_generated_id_and_no_phone_verification(): void
    {
        Notification::fake();
        $this->actingAsAdmin($this->admin('super_admin'));

        $response = $this->postJson('/api/v1/admin/customers', $this->payload())->assertCreated();

        $id = (string) $response->json('data.id');
        $this->assertSame(26, strlen($id), 'a ULID is generated');
        $response->assertJsonPath('data.email', 'nimal.perera@example.test')->assertJsonPath('data.first_name', 'Nimal');

        $user = User::query()->where('public_id', $id)->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertNull($user->phone_verified_at);
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('a temporary long passphrase 7', $user->password));
        $this->assertTrue(AuditLog::query()->where('action', 'customer.created')->exists());
    }

    public function test_a_taken_email_or_phone_is_reported(): void
    {
        $this->actingAsAdmin($this->admin('super_admin'));
        $this->postJson('/api/v1/admin/customers', $this->payload())->assertCreated();

        $this->postJson('/api/v1/admin/customers', $this->payload(['phone' => '+94779999999']))->assertUnprocessable()->assertJsonValidationErrors(['email']);
        $this->postJson('/api/v1/admin/customers', $this->payload(['email' => 'other@example.test']))->assertUnprocessable()->assertJsonValidationErrors(['phone']);
    }

    public function test_the_terms_confirmation_and_the_password_policy_are_required(): void
    {
        $this->actingAsAdmin($this->admin('super_admin'));

        $this->postJson('/api/v1/admin/customers', $this->payload(['terms_accepted' => false]))->assertUnprocessable()->assertJsonValidationErrors(['terms_accepted']);
        $this->postJson('/api/v1/admin/customers', $this->payload(['password' => 'short']))->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_type_and_status_cannot_be_chosen_by_the_request(): void
    {
        $this->actingAsAdmin($this->admin('super_admin'));

        $id = $this->postJson('/api/v1/admin/customers', $this->payload(['type' => 'admin', 'status' => 'suspended', 'email_verified_at' => now()->toDateTimeString()]))
            ->assertCreated()->json('data.id');

        $user = User::query()->where('public_id', $id)->firstOrFail();
        $this->assertTrue($user->isCustomer());
        $this->assertSame('active', $user->status->value);
        $this->assertNull($user->email_verified_at);
    }

    public function test_a_role_without_customers_create_is_refused(): void
    {
        $this->actingAsAdmin($this->admin('content_manager'));

        $this->postJson('/api/v1/admin/customers', $this->payload())->assertForbidden();
        $this->assertSame(0, User::query()->where('email', 'nimal.perera@example.test')->count());
    }

    public function test_without_an_organization_the_account_joins_the_platform(): void
    {
        Notification::fake();
        $this->actingAsAdmin($this->admin('super_admin'));

        $id = (string) $this->postJson('/api/v1/admin/customers', $this->payload())->assertCreated()
            ->assertJsonPath('data.organization.is_platform', true)->json('data.id');

        $user = User::query()->where('public_id', $id)->firstOrFail();
        $this->assertSame(Organization::platformId(), (int) $user->customerProfile->organization_id);
    }

    public function test_a_member_added_from_an_organization_page_belongs_to_that_organization(): void
    {
        Notification::fake();
        $admin = $this->admin('super_admin');
        $acme = app(CreateOrganization::class)($admin, ['slug' => 'acme', 'name' => 'Acme']);
        $this->actingAsAdmin($admin);

        $id = (string) $this->postJson('/api/v1/admin/customers', $this->payload(['organization' => $acme->public_id]))->assertCreated()
            ->assertJsonPath('data.organization.name', 'Acme')->json('data.id');

        $user = User::query()->where('public_id', $id)->firstOrFail();
        $this->assertSame($acme->id, (int) $user->customerProfile->organization_id);
        $this->getJson("/api/v1/admin/customers/{$id}")->assertOk()->assertJsonPath('data.organization.id', $acme->public_id);
    }

    public function test_the_detail_shows_the_full_profile_but_the_list_stays_lean(): void
    {
        Notification::fake();
        $this->actingAsAdmin($this->admin('super_admin'));

        $id = (string) $this->postJson('/api/v1/admin/customers', $this->payload())->assertCreated()->json('data.id');
        User::query()->where('public_id', $id)->firstOrFail()->customerProfile
            ->forceFill(['date_of_birth' => '1990-04-12', 'address_line' => '12 Galle Road'])->save();

        $this->getJson("/api/v1/admin/customers/{$id}")->assertOk()
            ->assertJsonPath('data.date_of_birth', '1990-04-12')
            ->assertJsonPath('data.address_line', '12 Galle Road')
            ->assertJsonPath('data.photo_url', null)
            ->assertJsonPath('data.verification_photo_url', null)
            ->assertJsonPath('data.memberships', [])
            ->assertJsonMissingPath('data.password');

        $this->getJson('/api/v1/admin/customers')->assertOk()
            ->assertJsonMissingPath('data.0.date_of_birth')
            ->assertJsonMissingPath('data.0.memberships');
    }

    public function test_an_organization_the_admin_does_not_work_with_is_refused(): void
    {
        $acme = app(CreateOrganization::class)($this->admin('super_admin'), ['slug' => 'acme', 'name' => 'Acme']);
        $this->actingAsAdmin($this->admin('admin'));

        $this->postJson('/api/v1/admin/customers', $this->payload(['organization' => $acme->public_id]))->assertNotFound();
        $this->postJson('/api/v1/admin/customers', $this->payload(['organization' => str_repeat('0', 26)]))->assertNotFound();
        $this->assertFalse(User::query()->where('email', 'nimal.perera@example.test')->exists());
    }
}
