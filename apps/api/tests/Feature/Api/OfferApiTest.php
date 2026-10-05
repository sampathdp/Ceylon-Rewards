<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Models\Partner;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CountsQueries;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class OfferApiTest extends TestCase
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

    public function test_callers_without_the_ability_are_refused(): void
    {
        $offer = PartnerOffer::factory()->create();

        $this->getJson('/api/v1/admin/offers')->assertUnauthorized();

        $this->asAdmin('content_manager'); // offers.view only
        $this->getJson('/api/v1/admin/offers')->assertOk();
        $this->getJson('/api/v1/admin/offers/'.$offer->public_id)->assertOk();
        $this->postJson('/api/v1/admin/offers', ['partner_id' => $offer->partner->public_id, 'title' => 'Nope'])->assertForbidden();
        $this->patchJson('/api/v1/admin/offers/'.$offer->public_id, ['title' => 'Nope'])->assertForbidden();
        $this->putJson('/api/v1/admin/offers/'.$offer->public_id.'/status', ['status' => 'paused'])->assertForbidden();
        $this->deleteJson('/api/v1/admin/offers/'.$offer->public_id)->assertForbidden();
    }

    public function test_create_always_makes_a_draft_and_audits_it(): void
    {
        $partner = Partner::factory()->active()->create();
        $this->asAdmin();

        $response = $this->postJson('/api/v1/admin/offers', [
            'partner_id' => $partner->public_id,
            'title' => 'Weekend brunch',
            'summary' => '20% off',
            'cta_label' => 'Book',
            'cta_url' => 'https://example.test/book',
            'ends_at' => now()->addMonth()->toIso8601String(),
            'status' => 'active', // forged: must be ignored
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.partner.id', $partner->public_id);

        $offer = PartnerOffer::query()->sole();
        $response->assertHeader('Location', route('admin.offers.show', $offer));
        $this->assertSame(LifecycleStatus::Draft, $offer->status);
        $this->assertTrue(AuditLog::query()->where('action', 'offer.created')->where('subject_public_id', $offer->public_id)->exists());
    }

    public function test_create_validates_partner_dates_and_cta_pair(): void
    {
        $deleted = Partner::factory()->create();
        $deleted->delete();
        $partner = Partner::factory()->create();
        $this->asAdmin();

        $this->postJson('/api/v1/admin/offers', [])->assertUnprocessable()->assertJsonValidationErrors(['partner_id', 'title']);
        $this->postJson('/api/v1/admin/offers', ['partner_id' => $deleted->public_id, 'title' => 'x'])->assertUnprocessable()->assertJsonValidationErrors(['partner_id']);
        $this->postJson('/api/v1/admin/offers', ['partner_id' => '12345', 'title' => 'Fine title'])->assertUnprocessable()->assertJsonValidationErrors(['partner_id']);

        $this->postJson('/api/v1/admin/offers', [
            'partner_id' => $partner->public_id, 'title' => 'Fine title',
            'starts_at' => '2030-01-10', 'ends_at' => '2030-01-01',
        ])->assertUnprocessable()->assertJsonValidationErrors(['ends_at']);

        $this->postJson('/api/v1/admin/offers', ['partner_id' => $partner->public_id, 'title' => 'Fine title', 'cta_label' => 'Go'])
            ->assertUnprocessable()->assertJsonValidationErrors(['cta_url']);
        $this->postJson('/api/v1/admin/offers', ['partner_id' => $partner->public_id, 'title' => 'Fine title', 'cta_label' => 'Go', 'cta_url' => 'ftp://x'])
            ->assertUnprocessable()->assertJsonValidationErrors(['cta_url']);

        $this->assertSame(0, PartnerOffer::query()->count());
    }

    public function test_update_is_partial_keeps_the_window_and_cta_consistent_and_refuses_expired_offers(): void
    {
        $offer = PartnerOffer::factory()->create(['title' => 'Old', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(10)]);
        $this->asAdmin();
        $url = '/api/v1/admin/offers/'.$offer->public_id;

        $this->patchJson($url, ['title' => 'New'])->assertOk()->assertJsonPath('data.title', 'New');

        // Only ends_at sent: it is compared with the STORED start.
        $this->patchJson($url, ['ends_at' => now()->toIso8601String()])->assertUnprocessable()->assertJsonValidationErrors(['ends_at']);
        // Clearing one half of the CTA pair would break the pair.
        $this->patchJson($url, ['cta_url' => null])->assertUnprocessable()->assertJsonValidationErrors(['cta_label']);
        $this->patchJson($url, ['cta_url' => null, 'cta_label' => null])->assertOk()->assertJsonPath('data.cta_url', null);

        $audit = AuditLog::query()->where('action', 'offer.updated')->orderBy('id')->first();
        $this->assertSame(['title' => 'Old'], $audit->old_values);

        $offer->forceFill(['status' => LifecycleStatus::Expired])->save();
        $this->patchJson($url, ['title' => 'Too late'])->assertStatus(409)->assertJsonPath('code', 'offer_expired');
    }

    public function test_going_live_requires_an_active_partner_and_an_open_window(): void
    {
        $inactive = Partner::factory()->create(); // draft
        $active = Partner::factory()->active()->create();
        $draft = PartnerOffer::factory()->draft()->create(['partner_id' => $inactive->id]);
        $lapsed = PartnerOffer::factory()->draft()->create(['partner_id' => $active->id, 'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay()]);
        $good = PartnerOffer::factory()->draft()->create(['partner_id' => $active->id]);
        $this->asAdmin();

        $this->putJson('/api/v1/admin/offers/'.$draft->public_id.'/status', ['status' => 'active'])->assertStatus(409)->assertJsonPath('code', 'partner_not_active');
        $this->putJson('/api/v1/admin/offers/'.$lapsed->public_id.'/status', ['status' => 'active'])->assertStatus(409)->assertJsonPath('code', 'offer_window_closed');

        $this->putJson('/api/v1/admin/offers/'.$good->public_id.'/status', ['status' => 'active'])->assertOk()->assertJsonPath('data.status', 'active');
        $this->putJson('/api/v1/admin/offers/'.$good->public_id.'/status', ['status' => 'paused'])->assertOk();
        $this->putJson('/api/v1/admin/offers/'.$good->public_id.'/status', ['status' => 'draft'])->assertStatus(409)->assertJsonPath('code', 'invalid_status_transition');
        $this->putJson('/api/v1/admin/offers/'.$good->public_id.'/status', ['status' => 'nonsense'])->assertUnprocessable();

        $this->assertSame(2, AuditLog::query()->where('action', 'offer.status_changed')->count());
    }

    public function test_only_drafts_can_be_deleted(): void
    {
        $live = PartnerOffer::factory()->create(); // active
        $draft = PartnerOffer::factory()->draft()->create();
        $this->asAdmin();

        $this->deleteJson('/api/v1/admin/offers/'.$live->public_id)->assertForbidden();
        $this->deleteJson('/api/v1/admin/offers/'.$draft->public_id)->assertNoContent();

        $this->assertDatabaseHas('partner_offers', ['id' => $live->id]);
        $this->assertDatabaseMissing('partner_offers', ['id' => $draft->id]);
        $this->assertTrue(AuditLog::query()->where('action', 'offer.deleted')->exists());
        $this->getJson('/api/v1/admin/offers/'.$draft->public_id)->assertNotFound();
    }

    public function test_list_pagination_filters_search_and_sort(): void
    {
        $a = Partner::factory()->active()->create();
        $b = Partner::factory()->active()->create();
        PartnerOffer::factory()->create(['partner_id' => $a->id, 'title' => 'Brunch deal', 'is_featured' => true]);
        PartnerOffer::factory()->draft()->create(['partner_id' => $a->id, 'title' => 'Dinner deal']);
        PartnerOffer::factory()->create(['partner_id' => $b->id, 'title' => '50% off massage']);
        $this->asAdmin();

        $titles = static fn ($r): array => array_column($r->json('data'), 'title');
        $sorted = static function (array $t): array {
            sort($t);

            return $t;
        };

        $this->assertCount(3, $this->getJson('/api/v1/admin/offers')->assertOk()->json('data'));
        $this->assertSame(['Brunch deal', 'Dinner deal'], $sorted($titles($this->getJson('/api/v1/admin/offers?partner='.$a->public_id))));
        $this->assertSame(['Dinner deal'], $titles($this->getJson('/api/v1/admin/offers?status=draft')));
        $this->assertSame(['Brunch deal'], $titles($this->getJson('/api/v1/admin/offers?featured=1')));
        $this->assertSame(['Dinner deal'], $titles($this->getJson('/api/v1/admin/offers?q=Din')));
        $this->assertSame([], $titles($this->getJson('/api/v1/admin/offers?partner=01ARZ3NDEKTSV4RRFFQ69G5FAV')));
        $this->assertSame(['Dinner deal', 'Brunch deal', '50% off massage'], $titles($this->getJson('/api/v1/admin/offers?sort=-title')));

        // LIKE wildcards in the search are literal text: "%" must not match everything.
        $this->assertSame([], $titles($this->getJson('/api/v1/admin/offers?q=%25%25')));
        $this->assertSame([], $titles($this->getJson('/api/v1/admin/offers?q=_')));

        $this->getJson('/api/v1/admin/offers?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/v1/admin/offers?per_page=500')->assertUnprocessable();
        $this->getJson('/api/v1/admin/offers?status=zzz')->assertUnprocessable();
        $this->getJson('/api/v1/admin/offers?sort=partner_id')->assertUnprocessable();
    }

    public function test_listing_does_not_run_per_row_queries(): void
    {
        $this->asAdmin();
        $this->getJson('/api/v1/admin/offers')->assertOk(); // warm-up

        PartnerOffer::factory()->count(3)->create();
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/offers')->assertOk());
        PartnerOffer::factory()->count(20)->create();
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/offers')->assertOk());

        $this->assertSame($small, $large);
    }

    public function test_response_never_contains_internal_ids(): void
    {
        PartnerOffer::factory()->create();
        $this->asAdmin();

        $body = (string) $this->getJson('/api/v1/admin/offers')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/"(id|partner_id|partner_discount_id)":\s*\d+/', $body);
    }
}
