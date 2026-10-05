<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CountsQueries;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class PartnerApiTest extends TestCase
{
    use CountsQueries;
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function asAdmin(string $role = 'admin'): static
    {
        return $this->actingAsAdmin($this->admin($role));
    }

    // --- authorization -----------------------------------------------------------

    public function test_anonymous_and_customer_callers_are_refused(): void
    {
        $partner = Partner::factory()->create();

        $this->getJson('/api/v1/admin/partners')->assertUnauthorized()->assertJsonPath('success', false)->assertJsonPath('code', 'unauthenticated');

        $this->actingAsCustomer($this->customer())->getJson('/api/v1/admin/partners/'.$partner->public_id)->assertUnauthorized();
    }

    public function test_read_only_role_can_view_but_not_change_partners(): void
    {
        $partner = Partner::factory()->create();
        $this->asAdmin('content_manager');

        $this->getJson('/api/v1/admin/partners')->assertOk();
        $this->getJson('/api/v1/admin/partners/'.$partner->public_id)->assertOk();

        $this->postJson('/api/v1/admin/partners', ['business_name' => 'Nope'])->assertForbidden()->assertJsonPath('code', 'forbidden');
        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['business_name' => 'Nope'])->assertForbidden();
        $this->putJson('/api/v1/admin/partners/'.$partner->public_id.'/status', ['status' => 'active'])->assertForbidden();
        $this->deleteJson('/api/v1/admin/partners/'.$partner->public_id)->assertForbidden();

        $this->assertDatabaseMissing('partners', ['business_name' => 'Nope']);
    }

    public function test_user_without_any_role_sees_nothing(): void
    {
        $this->asAdmin('no_such_role');

        $this->getJson('/api/v1/admin/partners')->assertForbidden();
    }

    // --- create ------------------------------------------------------------------

    public function test_create_makes_a_draft_with_generated_slug_categories_and_an_audit_entry(): void
    {
        [$dining, $spa] = [PartnerCategory::factory()->create(), PartnerCategory::factory()->create()];
        $this->asAdmin();

        $response = $this->postJson('/api/v1/admin/partners', [
            'business_name' => 'Galle Face Café',
            'description' => 'Sea views.',
            'website_url' => 'https://cafe.example.test',
            'category_ids' => [$spa->public_id, $dining->public_id],
            // Forged fields must not be mass-assigned.
            'status' => 'active', 'published_at' => '2020-01-01', 'id' => 99, 'public_id' => 'FORGED',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.slug', 'galle-face-cafe')
            ->assertJsonPath('data.published_at', null)
            ->assertJsonPath('data.categories.0.id', $spa->public_id)
            ->assertJsonPath('data.categories.0.is_primary', true)
            ->assertJsonPath('data.categories.1.is_primary', false);

        $partner = Partner::query()->sole();
        $response->assertHeader('Location', route('admin.partners.show', $partner));
        $this->assertSame($partner->public_id, $response->json('data.id'));
        $this->assertNotSame('FORGED', $partner->public_id);

        $log = AuditLog::query()->where('action', 'partner.created')->sole();
        $this->assertSame($partner->public_id, $log->subject_public_id);
        $this->assertSame('galle-face-cafe', $log->new_values['slug']);
    }

    public function test_generated_slugs_never_collide_even_with_soft_deleted_partners(): void
    {
        $this->asAdmin();

        $first = $this->postJson('/api/v1/admin/partners', ['business_name' => 'Lotus Spa'])->assertCreated()->json('data.slug');
        Partner::query()->where('slug', $first)->first()->delete();
        $second = $this->postJson('/api/v1/admin/partners', ['business_name' => 'Lotus Spa'])->assertCreated()->json('data.slug');

        $this->assertSame('lotus-spa', $first);
        $this->assertSame('lotus-spa-2', $second);
    }

    public function test_create_validates_every_field(): void
    {
        Partner::factory()->create(['slug' => 'taken']);
        $this->asAdmin();

        $this->postJson('/api/v1/admin/partners', [
            'business_name' => 'x',
            'slug' => 'Not A Slug',
            'website_url' => 'javascript:alert(1)',
            'is_featured' => 'maybe',
            'category_ids' => ['01ARZ3NDEKTSV4RRFFQ69G5FAV'],
        ])->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['business_name', 'slug', 'website_url', 'is_featured', 'category_ids.0']);

        $this->postJson('/api/v1/admin/partners', ['business_name' => 'Okay', 'slug' => 'taken'])
            ->assertUnprocessable()->assertJsonValidationErrors(['slug']);

        $this->postJson('/api/v1/admin/partners', [])->assertUnprocessable()->assertJsonValidationErrors(['business_name']);
        $this->assertSame(1, Partner::query()->count());
    }

    // --- update ------------------------------------------------------------------

    public function test_update_changes_only_sent_fields_and_audits_only_real_changes(): void
    {
        $partner = Partner::factory()->create(['business_name' => 'Old Name', 'description' => 'Same']);
        $this->asAdmin();

        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['business_name' => 'New Name', 'description' => 'Same'])
            ->assertOk()
            ->assertJsonPath('data.business_name', 'New Name')
            ->assertJsonPath('data.description', 'Same');

        $log = AuditLog::query()->where('action', 'partner.updated')->sole();
        $this->assertSame(['business_name' => 'Old Name'], $log->old_values);
        $this->assertSame(['business_name' => 'New Name'], $log->new_values);

        // A no-op update writes no audit entry.
        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['business_name' => 'New Name'])->assertOk();
        $this->assertSame(1, AuditLog::query()->where('action', 'partner.updated')->count());
    }

    public function test_update_cannot_change_status_or_take_another_partners_slug(): void
    {
        $other = Partner::factory()->create(['slug' => 'other']);
        $partner = Partner::factory()->create();
        $this->asAdmin();

        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['slug' => 'other'])->assertUnprocessable()->assertJsonValidationErrors(['slug']);
        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['slug' => $partner->slug])->assertOk(); // own slug is fine

        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['status' => 'active', 'published_at' => '2020-01-01'])->assertOk();
        $partner->refresh();
        $this->assertSame(PartnerStatus::Draft, $partner->status);
        $this->assertNull($partner->published_at);
        $this->assertNotNull($other);
    }

    public function test_update_replaces_categories(): void
    {
        [$a, $b] = [PartnerCategory::factory()->create(), PartnerCategory::factory()->create()];
        $partner = Partner::factory()->create();
        $partner->categories()->attach($a->id, ['is_primary' => true]);
        $this->asAdmin();

        $this->patchJson('/api/v1/admin/partners/'.$partner->public_id, ['category_ids' => [$b->public_id]])
            ->assertOk()->assertJsonCount(1, 'data.categories')->assertJsonPath('data.categories.0.id', $b->public_id);

        $log = AuditLog::query()->where('action', 'partner.updated')->sole();
        $this->assertSame([$a->public_id], $log->old_values['category_ids']);
    }

    // --- status lifecycle ----------------------------------------------------------

    public function test_status_follows_the_lifecycle_and_stamps_first_publication(): void
    {
        $partner = Partner::factory()->create();
        $this->asAdmin();
        $url = '/api/v1/admin/partners/'.$partner->public_id.'/status';

        $this->putJson($url, ['status' => 'active', 'reason' => 'Contract signed'])
            ->assertOk()->assertJsonPath('data.status', 'active');
        $firstPublished = $partner->refresh()->published_at;
        $this->assertNotNull($firstPublished);

        $this->putJson($url, ['status' => 'inactive'])->assertOk();
        $this->putJson($url, ['status' => 'active'])->assertOk();
        $this->assertEquals($firstPublished, $partner->refresh()->published_at, 'published_at is the FIRST publication');

        $log = AuditLog::query()->where('action', 'partner.status_changed')->orderBy('id')->first();
        $this->assertSame(['status' => 'draft'], $log->old_values);
        $this->assertSame('Contract signed', $log->new_values['reason']);
    }

    public function test_illegal_and_unknown_status_changes_are_refused(): void
    {
        $partner = Partner::factory()->create(); // draft
        $this->asAdmin();
        $url = '/api/v1/admin/partners/'.$partner->public_id.'/status';

        $this->putJson($url, ['status' => 'suspended'])->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->putJson($url, ['status' => 'banana'])->assertUnprocessable()->assertJsonValidationErrors(['status']);
        $this->putJson($url, [])->assertUnprocessable();
        $this->assertSame(PartnerStatus::Draft, $partner->refresh()->status);
    }

    // --- delete --------------------------------------------------------------------

    public function test_only_non_active_partners_can_be_deleted_and_their_slug_stays_reserved(): void
    {
        $live = Partner::factory()->active()->create();
        $draft = Partner::factory()->create(['slug' => 'gone-soon']);
        $this->asAdmin();

        $this->deleteJson('/api/v1/admin/partners/'.$live->public_id)->assertForbidden();
        $this->assertNotSoftDeleted($live);

        $this->deleteJson('/api/v1/admin/partners/'.$draft->public_id)->assertNoContent();
        $this->assertSoftDeleted($draft);
        $this->assertTrue(AuditLog::query()->where('action', 'partner.deleted')->exists());

        $this->getJson('/api/v1/admin/partners/'.$draft->public_id)->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->postJson('/api/v1/admin/partners', ['business_name' => 'Again', 'slug' => 'gone-soon'])->assertUnprocessable();
    }

    // --- read: shape, pagination, filters, search ----------------------------------

    public function test_unknown_partner_is_404_without_leaking_anything(): void
    {
        $this->asAdmin();

        $this->getJson('/api/v1/admin/partners/01ARZ3NDEKTSV4RRFFQ69G5FAV')->assertNotFound()
            ->assertJsonPath('success', false)->assertJsonPath('code', 'not_found');
        $this->getJson('/api/v1/admin/partners/1')->assertNotFound(); // numeric ids are never accepted
    }

    public function test_responses_expose_public_ids_only(): void
    {
        Partner::factory()->active()->create();
        $this->asAdmin();

        $body = (string) $this->getJson('/api/v1/admin/partners')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/"(id|partner_id)":\s*\d+/', $body);
        $this->assertStringNotContainsString('deleted_at', $body);
        $this->assertStringNotContainsString('logo_media_file_id', $body);
    }

    public function test_list_is_paginated_with_capped_page_size(): void
    {
        Partner::factory()->count(30)->create();
        $this->asAdmin();

        $this->getJson('/api/v1/admin/partners?per_page=10&page=2')->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.total', 30)
            ->assertJsonPath('meta.last_page', 3);

        $this->getJson('/api/v1/admin/partners')->assertOk()->assertJsonCount(24, 'data'); // default page size

        $this->getJson('/api/v1/admin/partners?per_page=101')->assertUnprocessable()->assertJsonValidationErrors(['per_page']);
        $this->getJson('/api/v1/admin/partners?per_page=0')->assertUnprocessable();
        $this->getJson('/api/v1/admin/partners?page=-1')->assertUnprocessable();
    }

    public function test_pages_do_not_repeat_or_skip_rows_when_sort_values_tie(): void
    {
        Partner::factory()->count(7)->create(['is_featured' => true]);
        $this->asAdmin();

        $seen = [];
        foreach ([1, 2, 3] as $page) {
            $seen = [...$seen, ...array_column($this->getJson("/api/v1/admin/partners?per_page=3&page={$page}&sort=-created_at")->json('data'), 'id')];
        }

        $this->assertCount(7, array_unique($seen));
    }

    public function test_filters_and_sorting(): void
    {
        $dining = PartnerCategory::factory()->create(['slug' => 'dining']);
        $a = Partner::factory()->active()->featured()->create(['business_name' => 'Alpha']);
        $b = Partner::factory()->active()->create(['business_name' => 'Bravo']);
        $c = Partner::factory()->create(['business_name' => 'Charlie']);
        $a->categories()->attach($dining->id, ['is_primary' => true]);
        $this->asAdmin();

        $names = static fn ($r): array => array_column($r->json('data'), 'business_name');

        $this->assertSame(['Alpha', 'Bravo'], $names($this->getJson('/api/v1/admin/partners?status=active')));
        $this->assertSame(['Charlie'], $names($this->getJson('/api/v1/admin/partners?status=draft')));
        $this->assertSame(['Alpha'], $names($this->getJson('/api/v1/admin/partners?featured=1')));
        $this->assertSame(['Alpha'], $names($this->getJson('/api/v1/admin/partners?category=dining')));
        $this->assertSame([], $names($this->getJson('/api/v1/admin/partners?category=nothing-here')));
        $this->assertSame(['Charlie', 'Bravo', 'Alpha'], $names($this->getJson('/api/v1/admin/partners?sort=-business_name')));
        $this->assertNotNull($b);
        $this->assertNotNull($c);
    }

    public function test_bad_filters_and_sorts_are_validation_errors_not_sql(): void
    {
        $this->asAdmin();

        foreach ([
            'status=drop table partners', 'status[]=active', 'featured=perhaps', 'category=A;B', 'q=ab', 'sort=password', 'sort=-business_name,;DROP', 'sort[]=x',
        ] as $query) {
            $this->getJson('/api/v1/admin/partners?'.$query)->assertUnprocessable();
        }

        $this->assertDatabaseCount('partners', 0);
        $this->assertTrue(Schema::hasTable('partners'));
    }

    public function test_listing_costs_the_same_number_of_queries_regardless_of_size(): void
    {
        $category = PartnerCategory::factory()->create();
        $make = function (int $n) use ($category): void {
            Partner::factory()->count($n)->create()->each(fn (Partner $p) => $p->categories()->attach($category->id, ['is_primary' => true]));
        };
        $this->asAdmin();

        $this->getJson('/api/v1/admin/partners')->assertOk(); // warm-up: the admin's abilities are loaded once per request cycle
        $make(3);
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/partners')->assertOk());
        $make(20);
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/partners')->assertOk());

        $this->assertSame($small, $large, 'listing must not run per-row queries (N+1)');
    }
}
