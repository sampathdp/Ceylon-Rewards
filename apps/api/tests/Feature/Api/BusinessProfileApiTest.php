<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Self-service business profile: a signed-in user submits a draft that admin must approve. */
class BusinessProfileApiTest extends TestCase
{
    use RefreshDatabase;

    private function owner(): User
    {
        return User::factory()->customer()->create();
    }

    private function as(User $user): static
    {
        return $this->actingAs($user, 'customer');
    }

    public function test_anonymous_callers_are_refused(): void
    {
        $this->getJson('/api/v1/me/business')->assertUnauthorized();
        $this->postJson('/api/v1/me/business', ['business_name' => 'Cafe'])->assertUnauthorized();
        $this->patchJson('/api/v1/me/business', ['business_name' => 'Cafe'])->assertUnauthorized();
    }

    public function test_submitting_creates_a_hidden_draft_owned_by_the_caller(): void
    {
        $user = $this->owner();
        $category = PartnerCategory::factory()->create();

        $response = $this->as($user)->postJson('/api/v1/me/business', [
            'business_name' => 'Galle Fort Cafe', 'description' => 'Coffee', 'website_url' => 'https://example.test',
            'category_ids' => [$category->public_id], 'contact_phone' => '+94 77 123 4567', 'contact_email' => 'owner@example.test',
        ])->assertCreated()
            ->assertJsonPath('data.business_name', 'Galle Fort Cafe')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.contact_phone', '+94 77 123 4567')
            ->assertJsonPath('data.categories.0.id', $category->public_id);

        $partner = Partner::query()->where('public_id', $response->json('data.id'))->firstOrFail();
        $this->assertSame('self', $partner->source);
        $this->assertNotNull($partner->submitted_at);
        $this->assertSame(PartnerStatus::Draft, $partner->status);
        $this->assertTrue($partner->owners()->whereKey($user->id)->exists());
        $this->assertDatabaseHas('audit_logs', ['action' => 'partner.submitted', 'subject_public_id' => $partner->public_id]);

        // Draft means not public yet.
        $this->getJson('/api/v1/public/partners/'.$partner->slug)->assertNotFound();
    }

    public function test_one_business_per_user(): void
    {
        $user = $this->owner();
        $this->as($user)->postJson('/api/v1/me/business', ['business_name' => 'First'])->assertCreated();

        $this->as($user)->postJson('/api/v1/me/business', ['business_name' => 'Second'])
            ->assertStatus(409)->assertJsonPath('code', 'business_exists');
        $this->assertSame(1, $user->ownedPartners()->count());
    }

    public function test_owner_cannot_set_slug_status_featured_or_ownership(): void
    {
        $user = $this->owner();
        $response = $this->as($user)->postJson('/api/v1/me/business', [
            'business_name' => 'Sneaky', 'slug' => 'taken-slug', 'status' => 'active', 'is_featured' => true, 'source' => 'admin',
        ])->assertCreated()->assertJsonPath('data.status', 'draft');

        $partner = Partner::query()->where('public_id', $response->json('data.id'))->firstOrFail();
        $this->assertNotSame('taken-slug', $partner->slug);
        $this->assertFalse($partner->is_featured);
        $this->assertSame('self', $partner->source);

        $this->as($user)->patchJson('/api/v1/me/business', ['status' => 'active', 'is_featured' => true, 'slug' => 'x'])->assertOk()
            ->assertJsonPath('data.status', 'draft');
        $this->assertFalse($partner->fresh()->is_featured);
    }

    public function test_owner_reads_and_edits_only_their_own_business(): void
    {
        $mine = $this->owner();
        $other = $this->owner();
        $this->as($other)->postJson('/api/v1/me/business', ['business_name' => 'Theirs'])->assertCreated();
        $this->as($mine)->postJson('/api/v1/me/business', ['business_name' => 'Mine'])->assertCreated();

        $this->as($mine)->patchJson('/api/v1/me/business', ['business_name' => 'Mine Renamed', 'contact_email' => 'new@example.test'])
            ->assertOk()->assertJsonPath('data.business_name', 'Mine Renamed')->assertJsonPath('data.contact_email', 'new@example.test');
        $this->as($mine)->getJson('/api/v1/me/business')->assertOk()->assertJsonPath('data.business_name', 'Mine Renamed');
        $this->assertSame('Theirs', $other->ownedPartners()->first()->business_name);
    }

    public function test_user_without_a_business_gets_404_and_validation_errors_are_422(): void
    {
        $user = $this->owner();
        $this->as($user)->getJson('/api/v1/me/business')->assertNotFound();
        $this->as($user)->postJson('/api/v1/me/business', ['business_name' => 'A', 'website_url' => 'javascript:alert(1)', 'contact_email' => 'nope'])
            ->assertUnprocessable();
    }

    public function test_a_suspended_business_cannot_be_edited_by_its_owner(): void
    {
        $user = $this->owner();
        $id = $this->as($user)->postJson('/api/v1/me/business', ['business_name' => 'Soon Suspended'])->json('data.id');
        Partner::query()->where('public_id', $id)->update(['status' => PartnerStatus::Suspended->value]);

        $this->as($user)->patchJson('/api/v1/me/business', ['business_name' => 'Edit'])->assertForbidden()->assertJsonPath('code', 'business_suspended');
    }
}
