<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Partners\Models\Partner;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * Partner search uses a MySQL FULLTEXT index (`ft_partners_search`). InnoDB only adds
 * rows to a full-text index when their transaction COMMITS, so this class cannot use
 * RefreshDatabase's wrapping transaction: it truncates before each test instead,
 * and again afterwards so the committed rows do not leak into other test classes.
 */
class PartnerSearchTest extends TestCase
{
    use DatabaseTruncation;
    use InteractsWithSecurity;

    /** Rows the organization migration creates (platform organization) must survive for later test classes. */
    protected array $exceptTables = ['organizations', 'organization_membership_settings', 'membership_programmes'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        $this->actingAsAdmin($this->admin('admin'));
    }

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    public function test_search_matches_words_in_name_and_description(): void
    {
        Partner::factory()->active()->create(['business_name' => 'Lotus Spa Colombo', 'description' => 'Ayurvedic treatments']);
        Partner::factory()->active()->create(['business_name' => 'Harbour Grill', 'description' => 'Seafood with a spa-like calm']);
        Partner::factory()->active()->create(['business_name' => 'Tea Estate Lodge', 'description' => 'Hill country stay']);

        $names = static fn ($r): array => array_column($r->json('data'), 'business_name');
        $sorted = static function (array $x): array {
            sort($x);

            return $x;
        };

        $this->assertSame(['Harbour Grill', 'Lotus Spa Colombo'], $sorted($names($this->getJson('/api/v1/admin/partners?q=spa'))));
        $this->assertSame(['Tea Estate Lodge'], $names($this->getJson('/api/v1/admin/partners?q=lodge')));
        $this->assertSame([], $names($this->getJson('/api/v1/admin/partners?q=nonexistentword')));

        // Combines with the other filters.
        $this->assertSame(['Lotus Spa Colombo', 'Harbour Grill'], $names($this->getJson('/api/v1/admin/partners?q=spa&status=active&sort=-business_name')));
    }

    public function test_search_input_is_never_interpreted_as_sql_or_boolean_operators(): void
    {
        Partner::factory()->active()->count(2)->create();

        foreach (['spa" OR 1=1 --', "'; DROP TABLE partners; --", '+++---***', '@@@', '(((spa', '%%%'] as $evil) {
            $this->getJson('/api/v1/admin/partners?'.http_build_query(['q' => $evil]))->assertOk();
        }

        $this->assertSame(2, Partner::query()->count());
    }

    public function test_public_directory_search_only_finds_active_partners(): void
    {
        Partner::factory()->active()->create(['business_name' => 'Visible Spa']);
        Partner::factory()->create(['business_name' => 'Hidden Spa']); // draft

        $names = array_column($this->getJson('/api/v1/public/partners?q=spa')->assertOk()->json('data'), 'name');

        $this->assertSame(['Visible Spa'], $names);
    }
}
