<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** Admin side of self-registered businesses: finding the queue and approving. */
class BusinessApprovalTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function submitted(): array
    {
        $owner = $this->customer();
        $id = $this->actingAs($owner, 'customer')->postJson('/api/v1/me/business', ['business_name' => 'Queue Cafe'])->assertCreated()->json('data.id');
        $this->flushSession();

        return [$owner, $id];
    }

    public function test_source_filter_lists_only_self_registered_businesses(): void
    {
        [, $id] = $this->submitted();
        Partner::factory()->create();

        $this->actingAsAdmin($this->admin('admin'))->getJson('/api/v1/admin/partners?source=self&status=draft')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.source', 'self');
        $this->getJson('/api/v1/admin/partners?source=bogus')->assertUnprocessable();
    }

    public function test_admin_sees_who_submitted_it(): void
    {
        [$owner, $id] = $this->submitted();

        $this->actingAsAdmin($this->admin('admin'))->getJson('/api/v1/admin/partners/'.$id)->assertOk()
            ->assertJsonPath('data.owners.0.email', $owner->email);
    }

    public function test_approving_publishes_and_notifies_the_owner_once(): void
    {
        [$owner, $id] = $this->submitted();

        $this->actingAsAdmin($this->admin('admin'))->putJson("/api/v1/admin/partners/{$id}/status", ['status' => 'active'])->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->assertSame(PartnerStatus::Active, Partner::query()->where('public_id', $id)->firstOrFail()->status);
        $this->assertDatabaseHas('notifications', ['user_id' => $owner->id, 'channel' => 'in_app', 'type' => 'partner.approved']);
        $this->getJson('/api/v1/public/partners/'.Partner::query()->where('public_id', $id)->value('slug'))->assertOk();

        // Pausing and re-activating later is not a new approval.
        $this->putJson("/api/v1/admin/partners/{$id}/status", ['status' => 'inactive'])->assertOk();
        $this->putJson("/api/v1/admin/partners/{$id}/status", ['status' => 'active'])->assertOk();
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_admin_created_partners_send_no_notification(): void
    {
        $partner = Partner::factory()->create(['status' => PartnerStatus::Draft]);

        $this->actingAsAdmin($this->admin('admin'))->putJson("/api/v1/admin/partners/{$partner->public_id}/status", ['status' => 'active'])->assertOk();

        $this->assertDatabaseCount('notifications', 0);
    }
}
