<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Communication\Models\Notification;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Actions\CreateOrganization;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * Organization-scoped membership operations (formerly programme operations): applications, HR verification,
 * central approval, employee imports, private documents. Ported from the Phase 2 ProgrammeCorporateTest.
 */
class OrganizationMembershipTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    /** @param list<array<string, mixed>> $eligibility */
    private function organization(string $slug, string $prefix, array $eligibility): Organization
    {
        $organization = app(CreateOrganization::class)($this->admin('super_admin'), ['slug' => $slug, 'name' => ucfirst($slug)]);
        $organization->settings->forceFill([
            'registration_enabled' => true, 'number_prefix' => $prefix, 'eligibility_fields' => $eligibility,
        ])->save();

        return $organization->fresh();
    }

    private function member(Organization $organization): User
    {
        $customer = $this->customer();
        $customer->customerProfile->forceFill(['organization_id' => $organization->id])->save();

        return $customer;
    }

    private function assign(Organization $organization, User $admin, string $role = 'hr'): void
    {
        DB::table('organization_user_assignments')->insert([
            'organization_id' => $organization->id, 'admin_user_id' => $admin->id,
            'role' => $role, 'assigned_by_user_id' => $admin->id,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_scoped_hr_verification_and_central_approval(): void
    {
        $central = $this->admin('membership_admin');
        $this->actingAsAdmin($central);
        $organization = $this->postJson('/api/v1/admin/organizations', ['slug' => 'hnb', 'name' => 'HNB'])
            ->assertCreated()->assertJsonPath('data.slug', 'hnb')->json('data.id');
        $this->putJson("/api/v1/admin/organizations/{$organization}/membership-settings", [
            'registration_enabled' => true, 'number_prefix' => 'CR/HNB/', 'number_padding' => 4,
            'validity_months' => 12, 'approval_sla_working_hours' => 48,
            'eligibility_fields' => [['key' => 'employee_number', 'label' => 'Employee number', 'type' => 'text', 'required' => true]],
        ])->assertOk();
        $model = Organization::query()->where('public_id', $organization)->firstOrFail();
        $plan = MembershipPlan::factory()->create(['organization_id' => $model->id]);

        $hr = $this->admin('hr_admin');
        $this->actingAsAdmin($hr)->getJson('/api/v1/admin/organizations')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/admin/organizations/{$organization}")->assertNotFound();
        $this->actingAsAdmin($central)->putJson("/api/v1/admin/organizations/{$organization}/assignments", [
            'partner_ids' => [], 'offer_ids' => [], 'admins' => [['user_id' => $hr->public_id, 'role' => 'hr']],
        ])->assertOk();
        $this->actingAsAdmin($hr)->getJson('/api/v1/admin/organizations')->assertOk()->assertJsonCount(1, 'data');

        $customer = $this->member($model);
        $this->actingAsAdmin($central)->postJson('/api/v1/admin/memberships', [
            'customer_id' => $customer->public_id, 'plan_id' => $plan->public_id,
        ])->assertStatus(409)->assertJsonPath('code', 'application_required');
        $this->actingAsCustomer($customer);
        $this->postJson('/api/v1/me/applications', ['answers' => []])->assertUnprocessable();
        $id = $this->postJson('/api/v1/me/applications', ['answers' => ['employee_number' => 'E-123']])
            ->assertCreated()->assertJsonPath('data.organization.slug', 'hnb')->json('data.id');
        $this->postJson('/api/v1/me/applications', ['answers' => ['employee_number' => 'E-123']])->assertStatus(409);

        $this->actingAsAdmin($central)->postJson("/api/v1/admin/applications/{$id}/review", [
            'decision' => 'approved', 'plan_id' => $plan->public_id,
        ])->assertStatus(409)->assertJsonPath('code', 'employee_not_verified');
        $this->actingAsAdmin($hr)->postJson("/api/v1/admin/applications/{$id}/employee-verification", ['status' => 'verified'])->assertOk();
        $this->postJson("/api/v1/admin/applications/{$id}/review", ['decision' => 'approved', 'plan_id' => $plan->public_id])->assertForbidden();
        $this->actingAsAdmin($central)->postJson("/api/v1/admin/applications/{$id}/review", [
            'decision' => 'approved', 'plan_id' => $plan->public_id,
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        $membership = Membership::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('pending', $membership->status->value);
        $this->assertSame('CR/HNB/0001', $membership->membership_number);
        $this->assertSame($model->id, $membership->organization_id);
        $this->actingAsAdmin($hr)->postJson("/api/v1/admin/memberships/{$membership->public_id}/activation")->assertForbidden();
        $this->actingAsAdmin($central)->postJson("/api/v1/admin/memberships/{$membership->public_id}/activation")->assertOk();
        $this->assertTrue($membership->fresh()->isEntitled());

        $membership->forceFill(['expires_at' => now()->addDays(10)])->save();
        $this->artisan('memberships:notify-expiring')->assertSuccessful();
        $this->artisan('memberships:notify-expiring')->assertSuccessful();
        $this->assertSame(1, Notification::query()->where('user_id', $customer->id)->where('type', 'membership.expiry_reminder')->count());

        $model->forceFill(['status' => 'suspended'])->save();
        $this->assertFalse($membership->fresh()->isEntitled(), 'a suspended organization suspends its members\' entitlement');
    }

    public function test_a_plan_of_another_organization_cannot_be_used(): void
    {
        $hnb = $this->organization('hnb', 'CR/HNB/', []);
        $other = $this->organization('other-bank', 'CR/OTH/', []);
        $foreignPlan = MembershipPlan::factory()->create(['organization_id' => $other->id]);
        $customer = $this->member($hnb);
        $this->actingAsAdmin($this->admin('membership_admin'))->postJson('/api/v1/admin/memberships', [
            'customer_id' => $customer->public_id, 'plan_id' => $foreignPlan->public_id,
        ])->assertStatus(409)->assertJsonPath('code', 'organization_mismatch');
        $this->assertDatabaseMissing('memberships', ['customer_id' => $customer->id]);
    }

    public function test_employee_import_previews_duplicates_and_never_activates_memberships(): void
    {
        $organization = $this->organization('employee-test', 'CR/EMP/',
            [['key' => 'employee_number', 'label' => 'Employee number', 'type' => 'text', 'required' => true]]);
        $customer = $this->member($organization);
        $hr = $this->admin('hr_admin');
        $this->assign($organization, $hr);
        $base = "/api/v1/admin/organizations/{$organization->public_id}/imports";

        $csv = "email,employee_number\n{$customer->email},E-100\n{$customer->email},E-101\ninvalid,E-102\nmissing@example.test,E-103\n";
        $this->actingAsAdmin($hr);
        $preview = $this->post($base, ['file' => UploadedFile::fake()->createWithContent('employees.csv', $csv)], ['Accept' => 'application/json'])->assertOk();
        $id = $preview->json('data.id');
        $preview->assertJsonPath('data.skipped_count', 1)->assertJsonPath('data.failed_count', 2);
        $this->postJson("{$base}/{$id}/commit")->assertOk()->assertJsonPath('data.success_count', 1);
        $this->postJson("{$base}/{$id}/commit")->assertStatus(409);
        $this->assertDatabaseHas('organization_employee_records', [
            'organization_id' => $organization->id, 'customer_id' => $customer->id,
            'employee_number' => 'E-100', 'status' => 'pending',
        ]);
        $this->assertDatabaseMissing('memberships', ['customer_id' => $customer->id]);

        $otherHr = $this->admin('hr_admin');
        $this->actingAsAdmin($otherHr)->getJson("{$base}/{$id}")->assertNotFound();
    }

    public function test_private_application_document_requires_ownership_or_organization_assignment(): void
    {
        Storage::fake('private_media');
        $organization = $this->organization('document-test', 'CR/DOC/',
            [['key' => 'identity_proof', 'label' => 'Identity proof', 'type' => 'document', 'required' => true]]);
        $owner = $this->member($organization);
        $this->actingAsCustomer($owner);
        $application = $this->postJson('/api/v1/me/applications', ['answers' => []])->assertCreated()->json('data.id');
        $document = $this->post("/api/v1/me/applications/{$application}/documents", [
            'kind' => 'identity_proof', 'file' => UploadedFile::fake()->image('proof.jpg', 300, 300),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $customerPath = "/api/v1/me/applications/{$application}/documents/{$document}";
        $this->get($customerPath)->assertOk();
        $this->actingAsCustomer($this->customer())->get($customerPath)->assertNotFound();

        $hr = $this->admin('hr_admin');
        $adminPath = "/api/v1/admin/applications/{$application}/documents/{$document}";
        $this->actingAsAdmin($hr)->get($adminPath)->assertNotFound();
        $this->assign($this->organization('elsewhere', 'CR/ELS/', []), $hr);
        $this->get($adminPath)->assertNotFound(); // assigned, but to another organization
        $this->assign($organization, $hr);
        $this->get($adminPath)->assertOk();
    }

    public function test_vehicle_change_requires_new_manual_verification_before_approval(): void
    {
        $organization = $this->organization('vehicle-test', 'CR/CAR/',
            [['key' => 'vehicle_registration', 'label' => 'Vehicle registration', 'type' => 'text', 'required' => true]]);
        $plan = MembershipPlan::factory()->create(['organization_id' => $organization->id]);
        $customer = $this->member($organization);
        $application = $this->actingAsCustomer($customer)->postJson('/api/v1/me/applications', [
            'answers' => ['vehicle_registration' => 'CB-1234'],
        ])->assertCreated()->json('data.id');

        $this->actingAsAdmin($this->admin('membership_admin'));
        $base = "/api/v1/admin/applications/{$application}";
        $this->postJson("{$base}/vehicle-verification", ['status' => 'verified'])->assertOk();
        $this->postJson("{$base}/vehicle-change-review", ['registration_number' => 'CB-1234', 'reason' => 'Ownership change reported'])->assertStatus(202);
        $this->postJson("{$base}/review", ['decision' => 'approved', 'plan_id' => $plan->public_id])
            ->assertStatus(409)->assertJsonPath('code', 'vehicle_not_verified');
        $this->assertDatabaseMissing('memberships', ['customer_id' => $customer->id]);
    }

    public function test_application_queue_is_scoped_to_assigned_organizations(): void
    {
        $a = $this->organization('alpha-co', 'CR/ALP/', []);
        $b = $this->organization('beta-co', 'CR/BET/', []);
        foreach ([$a, $b] as $organization) {
            $this->actingAsCustomer($this->member($organization))->postJson('/api/v1/me/applications', ['answers' => []])->assertCreated();
        }
        $hr = $this->admin('hr_admin');
        $this->assign($a, $hr);
        $rows = $this->actingAsAdmin($hr)->getJson('/api/v1/admin/applications')->assertOk()->json('data');
        $this->assertCount(1, $rows);
        $this->assertSame('alpha-co', $rows[0]['organization']['slug']);
        $this->getJson("/api/v1/admin/applications?organization={$b->public_id}")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/v1/admin/organizations/{$b->public_id}")->assertNotFound();

        // An organization administrator holds the report abilities, but only for its own organization.
        $orgAdmin = $this->admin('corporate_admin');
        $this->assign($a, $orgAdmin, 'corporate_admin');
        $this->actingAsAdmin($orgAdmin)->getJson("/api/v1/admin/organizations/{$a->public_id}/memberships")->assertOk();
        $this->getJson("/api/v1/admin/organizations/{$a->public_id}/report")->assertOk();
        $this->getJson("/api/v1/admin/organizations/{$b->public_id}/memberships")->assertNotFound();
        $this->getJson("/api/v1/admin/organizations/{$b->public_id}/report")->assertNotFound();
    }
}
