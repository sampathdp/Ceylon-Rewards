<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Geography\Models\District;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerLocation;
use App\Modules\Partners\Models\PartnerLocationHour;
use App\Shared\Enums\LifecycleStatus;
use Database\Factories\PartnerDiscountFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CountsQueries;
use Tests\TestCase;

/** What the public website reads besides the directory itself: benefits, images, hours, categories, districts, offers. */
class PublicCatalogApiTest extends TestCase
{
    use CountsQueries;
    use RefreshDatabase;

    public function test_partner_shows_its_current_discounts_best_first_and_hides_lapsed_ones(): void
    {
        $partner = Partner::factory()->active()->create();
        PartnerDiscountFactory::new()->create(['partner_id' => $partner->id, 'title' => 'Small', 'percent_value' => 5]);
        PartnerDiscountFactory::new()->create(['partner_id' => $partner->id, 'title' => 'Big', 'percent_value' => 20]);
        PartnerDiscountFactory::new()->create(['partner_id' => $partner->id, 'title' => 'Lapsed', 'percent_value' => 50, 'starts_at' => now()->subMonth(), 'ends_at' => now()->subDay()]);
        PartnerDiscountFactory::new()->create(['partner_id' => $partner->id, 'title' => 'Draft', 'percent_value' => 40, 'status' => LifecycleStatus::Draft]);
        PartnerDiscountFactory::new()->customBenefit('Free dessert')->create(['partner_id' => $partner->id, 'title' => 'Dessert', 'percent_value' => null]);

        $response = $this->getJson('/api/v1/public/partners/'.$partner->slug)->assertOk();
        $discounts = $response->json('data.discounts');

        $this->assertSame(['Big', 'Small', 'Dessert'], array_column($discounts, 'title'));
        $this->assertEquals(20, $discounts[0]['percent']);
        $this->assertNull($discounts[0]['benefit']);
        $this->assertSame('Free dessert', $discounts[2]['benefit']);
        $this->assertNull($discounts[2]['percent']);
    }

    public function test_partner_images_and_hours_are_public_shapes_only(): void
    {
        $cover = MediaFile::factory()->create(['path' => 'demo/cover.jpg', 'alt_text' => 'Terrace at dusk']);
        $secret = MediaFile::factory()->private()->create(['path' => 'private/selfie.jpg']);
        $partner = Partner::factory()->active()->create(['cover_media_file_id' => $cover->id, 'logo_media_file_id' => $secret->id]);
        $location = PartnerLocation::factory()->primary()->create(['partner_id' => $partner->id, 'district_id' => District::factory()->create()->id]);
        PartnerLocationHour::create(['partner_location_id' => $location->id, 'weekday' => 1, 'opens_at' => '09:00:00', 'closes_at' => '17:30:00']);

        $body = $this->getJson('/api/v1/public/partners/'.$partner->slug)->assertOk()
            ->assertJsonPath('data.cover.alt', 'Terrace at dusk')
            ->assertJsonPath('data.logo.url', null, 'a private file never gets a URL')
            ->assertJsonPath('data.locations.0.hours.0', ['weekday' => 1, 'opens_at' => '09:00', 'closes_at' => '17:30']);

        $this->assertStringContainsString('demo/cover.jpg', (string) $body->json('data.cover.url'));
        $json = (string) $body->getContent();
        foreach (['private/selfie.jpg', 'sha256', 'disk', 'public_media', 'uploaded_by'] as $leak) {
            $this->assertStringNotContainsString($leak, $json);
        }
    }

    public function test_categories_list_active_ones_with_active_partner_counts(): void
    {
        $dining = PartnerCategory::factory()->create(['slug' => 'dining', 'sort_order' => 1]);
        PartnerCategory::factory()->create(['slug' => 'hidden', 'is_active' => false]);
        Partner::factory()->active()->create()->categories()->attach($dining->id, ['is_primary' => true]);
        Partner::factory()->create()->categories()->attach($dining->id, ['is_primary' => true]); // draft: not counted
        $gone = Partner::factory()->active()->create();
        $gone->categories()->attach($dining->id, ['is_primary' => true]);
        $gone->delete();

        $response = $this->getJson('/api/v1/public/categories')->assertOk()->assertJsonPath('success', true);

        $this->assertSame(['dining'], array_column($response->json('data'), 'slug'));
        $this->assertSame(1, $response->json('data.0.partners_count'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function test_districts_list_only_places_with_an_active_outlet_of_an_active_partner(): void
    {
        $galle = District::factory()->create(['name' => 'Galle', 'slug' => 'galle']);
        $kandy = District::factory()->create(['name' => 'Kandy', 'slug' => 'kandy']);
        $empty = District::factory()->create(['name' => 'Empty', 'slug' => 'empty']);
        $draftOnly = District::factory()->create(['name' => 'Drafty', 'slug' => 'drafty']);

        PartnerLocation::factory()->create(['partner_id' => Partner::factory()->active()->create()->id, 'district_id' => $kandy->id]);
        PartnerLocation::factory()->create(['partner_id' => Partner::factory()->active()->create()->id, 'district_id' => $galle->id]);
        PartnerLocation::factory()->create(['partner_id' => Partner::factory()->create()->id, 'district_id' => $draftOnly->id]);

        $slugs = array_column($this->getJson('/api/v1/public/districts')->assertOk()->json('data'), 'slug');

        $this->assertSame(['galle', 'kandy'], $slugs);
        $this->assertNotContains($empty->slug, $slugs);
    }

    public function test_offers_list_only_running_offers_of_active_partners(): void
    {
        $live = Partner::factory()->active()->create(['slug' => 'live-partner']);
        $draftPartner = Partner::factory()->create();
        $discount = PartnerDiscountFactory::new()->create(['partner_id' => $live->id, 'percent_value' => 15]);

        PartnerOffer::factory()->create(['partner_id' => $live->id, 'title' => 'Running', 'partner_discount_id' => $discount->id, 'is_featured' => true]);
        PartnerOffer::factory()->create(['partner_id' => $live->id, 'title' => 'Plain']);
        PartnerOffer::factory()->draft()->create(['partner_id' => $live->id, 'title' => 'Draft offer']);
        PartnerOffer::factory()->lapsed()->create(['partner_id' => $live->id, 'title' => 'Lapsed offer']);
        PartnerOffer::factory()->create(['partner_id' => $live->id, 'title' => 'Future', 'starts_at' => now()->addWeek(), 'ends_at' => now()->addMonth()]);
        PartnerOffer::factory()->create(['partner_id' => $draftPartner->id, 'title' => 'Of a draft partner']);

        $response = $this->getJson('/api/v1/public/offers')->assertOk()->assertJsonPath('success', true);

        $this->assertSame(['Running', 'Plain'], array_column($response->json('data'), 'title'), 'featured first; drafts, lapsed, future and draft-partner offers are hidden');
        $this->assertSame('live-partner', $response->json('data.0.partner.slug'));
        $this->assertEquals(15, $response->json('data.0.discount.percent'));
        $this->assertNull($response->json('data.1.discount'));
        $this->assertSame(2, $response->json('meta.total'));

        $this->assertCount(1, $this->getJson('/api/v1/public/offers?featured=1')->json('data'));
        $this->assertCount(2, $this->getJson('/api/v1/public/offers?partner=live-partner')->json('data'));
        $this->assertCount(0, $this->getJson('/api/v1/public/offers?partner=nobody')->json('data'));
        $this->getJson('/api/v1/public/offers?per_page=51')->assertUnprocessable();
        $this->getJson('/api/v1/public/offers?partner=Bad;Slug')->assertUnprocessable();
        $this->assertCount(0, $response->headers->getCookies());
    }

    public function test_public_catalog_endpoints_do_not_run_per_row_queries(): void
    {
        $district = District::factory()->create();
        $make = function (int $n) use ($district): void {
            Partner::factory()->active()->count($n)->create()->each(function (Partner $p) use ($district): void {
                PartnerLocation::factory()->primary()->create(['partner_id' => $p->id, 'district_id' => $district->id]);
                $discount = PartnerDiscountFactory::new()->create(['partner_id' => $p->id]);
                PartnerOffer::factory()->create(['partner_id' => $p->id, 'partner_discount_id' => $discount->id]);
            });
        };
        $urls = ['/api/v1/public/partners', '/api/v1/public/offers', '/api/v1/public/categories', '/api/v1/public/districts'];
        $measure = fn (): array => array_map(fn (string $url): int => $this->queriesDuring(fn () => $this->getJson($url)->assertOk()), $urls);

        $make(3);
        $small = $measure();
        $make(15);
        $large = $measure();

        $this->assertSame($small, $large, 'public catalog queries must not grow with the number of rows');
    }
}
