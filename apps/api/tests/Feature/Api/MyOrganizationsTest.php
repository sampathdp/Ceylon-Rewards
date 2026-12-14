<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Modules\Organizations\Actions\CreateOrganization;
use App\Modules\Organizations\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * GET /me/organizations: which organizations the signed-in customer belongs to, worked out from
 * their own records only. The web app uses it to choose where to send someone after sign-in.
 */
class MyOrganizationsTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function organization(string $slug, bool $published = true): Organization
    {
        $organization = app(CreateOrganization::class)($this->admin('super_admin'), ['slug' => $slug, 'name' => ucfirst($slug)]);
        if ($published) {
            $organization->website->forceFill(['status' => 'published'])->save();
        }

        return $organization->fresh();
    }

    private function membership(User $customer, Organization $organization, string $state = 'active'): void
    {
        $plan = MembershipPlan::factory()->create(['organization_id' => $organization->id]);
        $factory = Membership::factory();
        if ($state === 'expired') {
            $factory = $factory->expired();
        }
        $factory->create(['customer_id' => $customer->id, 'membership_plan_id' => $plan->id, 'organization_id' => $organization->id]);
    }

    public function test_a_guest_is_refused(): void
    {
        $this->getJson('/api/v1/me/organizations')->assertUnauthorized();
    }

    public function test_a_platform_customer_belongs_to_no_organization(): void
    {
        $this->actingAsCustomer($this->customer())->getJson('/api/v1/me/organizations')
            ->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.active', null);
    }

    public function test_the_account_organization_is_active_and_linked_to_its_live_website(): void
    {
        $euro = $this->organization('euro');
        $customer = $this->customer();
        $customer->customerProfile->forceFill(['organization_id' => $euro->id])->save();

        $this->actingAsCustomer($customer)->getJson('/api/v1/me/organizations')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.active', 'euro')
            ->assertJsonPath('data.0.slug', 'euro')
            ->assertJsonPath('data.0.website_path', '/euro')
            ->assertJsonPath('data.0.is_account_organization', true);
    }

    public function test_an_unpublished_or_suspended_website_has_no_path(): void
    {
        $draft = $this->organization('draft-org', false);
        $customer = $this->customer();
        $customer->customerProfile->forceFill(['organization_id' => $draft->id])->save();
        $this->actingAsCustomer($customer)->getJson('/api/v1/me/organizations')->assertOk()
            ->assertJsonPath('data.0.website_path', null);

        $live = $this->organization('suspended-org');
        $live->forceFill(['status' => 'suspended'])->save();
        $customer->customerProfile->forceFill(['organization_id' => $live->id])->save();
        $this->actingAsCustomer($customer)->getJson('/api/v1/me/organizations')->assertOk()
            ->assertJsonPath('data.0.website_path', null);
    }

    public function test_memberships_add_organizations_and_each_customer_sees_only_their_own(): void
    {
        $alpha = $this->organization('alpha');
        $beta = $this->organization('beta');
        $customer = $this->customer();
        $this->membership($customer, $alpha);
        $this->membership($customer, $beta, 'expired');

        $rows = $this->actingAsCustomer($customer)->getJson('/api/v1/me/organizations')->assertOk()
            ->assertJsonPath('meta.active', null)->json('data');
        $this->assertEqualsCanonicalizing(['alpha', 'beta'], array_column($rows, 'slug'));
        $this->assertEqualsCanonicalizing(['active', 'expired'], array_column($rows, 'membership_status'));

        // Another customer sees none of them.
        $this->actingAsCustomer($this->customer())->getJson('/api/v1/me/organizations')->assertOk()->assertJsonCount(0, 'data');
    }
}
