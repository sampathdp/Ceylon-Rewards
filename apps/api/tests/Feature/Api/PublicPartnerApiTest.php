<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Geography\Models\District;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerContact;
use App\Modules\Partners\Models\PartnerLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CountsQueries;
use Tests\TestCase;

class PublicPartnerApiTest extends TestCase
{
    use CountsQueries;
    use RefreshDatabase;

    private function names(string $query = ''): array
    {
        return array_column($this->getJson('/api/v1/public/partners'.$query)->assertOk()->json('data'), 'name');
    }

    public function test_only_active_partners_are_listed_and_readable(): void
    {
        $live = Partner::factory()->active()->create(['business_name' => 'Live One']);
        $draft = Partner::factory()->create();
        $suspended = Partner::factory()->create(['status' => PartnerStatus::Suspended]);
        $gone = Partner::factory()->active()->create();
        $gone->delete();

        $this->assertSame(['Live One'], $this->names());

        $this->getJson('/api/v1/public/partners/'.$live->slug)->assertOk()->assertJsonPath('success', true)->assertJsonPath('data.name', 'Live One');
        foreach ([$draft, $suspended, $gone] as $hidden) {
            $this->getJson('/api/v1/public/partners/'.$hidden->slug)->assertNotFound()->assertJsonPath('code', 'not_found');
        }
        $this->getJson('/api/v1/public/partners/does-not-exist')->assertNotFound();
        $this->getJson('/api/v1/public/partners/Bad_Slug!')->assertNotFound();
    }

    public function test_public_resource_exposes_no_internal_or_private_data(): void
    {
        $partner = Partner::factory()->active()->create(['legal_name' => 'Secret Legal (Pvt) Ltd']);
        PartnerContact::create(['partner_id' => $partner->id, 'name' => 'Private Person', 'email' => 'private@example.test']);
        $district = District::factory()->create();
        PartnerLocation::factory()->create(['partner_id' => $partner->id, 'district_id' => $district->id]);

        $body = (string) $this->getJson('/api/v1/public/partners')->assertOk()->getContent();
        $single = (string) $this->getJson('/api/v1/public/partners/'.$partner->slug)->assertOk()->getContent();

        foreach ([$body, $single] as $json) {
            $this->assertStringNotContainsString('Secret Legal', $json);
            $this->assertStringNotContainsString('Private Person', $json);
            $this->assertStringNotContainsString('private@example.test', $json);
            $this->assertStringNotContainsString('"status"', $json);
            $this->assertStringNotContainsString('published_at', $json);
            $this->assertDoesNotMatchRegularExpression('/"(id|partner_id|district_id)":\s*\d+/', $json);
        }
    }

    public function test_only_active_outlets_are_shown(): void
    {
        $partner = Partner::factory()->active()->create();
        $district = District::factory()->create(['name' => 'Galle', 'slug' => 'galle']);
        PartnerLocation::factory()->create(['partner_id' => $partner->id, 'district_id' => $district->id, 'name' => 'Open Branch']);
        $closed = PartnerLocation::factory()->create(['partner_id' => $partner->id, 'district_id' => $district->id, 'name' => 'Closed Branch']);
        $closed->forceFill(['status' => 'inactive'])->save();

        $response = $this->getJson('/api/v1/public/partners/'.$partner->slug)->assertOk()->assertJsonCount(1, 'data.locations');

        $this->assertSame('Open Branch', $response->json('data.locations.0.name'));
        $this->assertSame(['slug' => 'galle', 'name' => 'Galle'], $response->json('data.locations.0.district'));
    }

    public function test_filters(): void
    {
        $dining = PartnerCategory::factory()->create(['slug' => 'dining']);
        $galle = District::factory()->create(['slug' => 'galle']);
        $kandy = District::factory()->create(['slug' => 'kandy']);

        $a = Partner::factory()->active()->featured()->create(['business_name' => 'Alpha']);
        $b = Partner::factory()->active()->create(['business_name' => 'Bravo']);
        $a->categories()->attach($dining->id, ['is_primary' => true]);
        PartnerLocation::factory()->create(['partner_id' => $a->id, 'district_id' => $galle->id]);
        PartnerLocation::factory()->create(['partner_id' => $b->id, 'district_id' => $kandy->id]);

        $this->assertSame(['Alpha', 'Bravo'], $this->names(), 'featured first, then by name');
        $this->assertSame(['Alpha'], $this->names('?category=dining'));
        $this->assertSame(['Bravo'], $this->names('?district=kandy'));
        $this->assertSame(['Alpha'], $this->names('?featured=1'));
        $this->assertSame([], $this->names('?district=nowhere'));

        $this->getJson('/api/v1/public/partners?category=Bad;Value')->assertUnprocessable();
        $this->getJson('/api/v1/public/partners?featured=maybe')->assertUnprocessable();
    }

    public function test_public_pagination_is_capped_lower_than_admin(): void
    {
        Partner::factory()->active()->count(30)->create();

        $this->getJson('/api/v1/public/partners?per_page=10&page=3')->assertOk()
            ->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 30)->assertJsonPath('meta.current_page', 3);
        $this->getJson('/api/v1/public/partners')->assertOk()->assertJsonCount(24, 'data');
        $this->getJson('/api/v1/public/partners?per_page=50')->assertOk();
        $this->getJson('/api/v1/public/partners?per_page=51')->assertUnprocessable();
    }

    public function test_public_responses_are_cacheable_and_start_no_session(): void
    {
        $partner = Partner::factory()->active()->create();

        foreach (['/api/v1/public/partners', '/api/v1/public/partners/'.$partner->slug] as $url) {
            $response = $this->getJson($url)->assertOk();

            $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
            $this->assertStringContainsString('s-maxage', (string) $response->headers->get('Cache-Control'));
            $this->assertCount(0, $response->headers->getCookies(), 'no cookie on a public endpoint');
        }
    }

    public function test_directory_does_not_run_per_row_queries(): void
    {
        $district = District::factory()->create();
        $category = PartnerCategory::factory()->create();
        $make = function (int $n) use ($district, $category): void {
            Partner::factory()->active()->count($n)->create()->each(function (Partner $p) use ($district, $category): void {
                $p->categories()->attach($category->id, ['is_primary' => true]);
                PartnerLocation::factory()->count(2)->create(['partner_id' => $p->id, 'district_id' => $district->id, 'is_primary' => false]);
            });
        };

        $make(3);
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/public/partners')->assertOk());
        $make(20);
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/public/partners')->assertOk());

        $this->assertSame($small, $large);
    }
}
