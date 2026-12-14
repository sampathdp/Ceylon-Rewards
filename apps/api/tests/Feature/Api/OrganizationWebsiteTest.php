<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationPage;
use App\Modules\Organizations\Support\BlockSchema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/**
 * Organization websites: provisioning, lifecycle, public resolution, branding, CMS pages, navigation,
 * media and tenant isolation (docs/ORGANIZATION_WEBSITE_FEATURE_SPECIFICATION.md).
 */
class OrganizationWebsiteTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
        Storage::fake('public_media');
        $this->super = $this->admin('super_admin');
        $this->actingAsAdmin($this->super);
    }

    private function create(string $slug, string $name = 'Acme Bank'): string
    {
        return $this->actingAsAdmin($this->super)->postJson('/api/v1/admin/organizations', ['slug' => $slug, 'name' => $name])
            ->assertCreated()->json('data.id');
    }

    private function base(string $organization): string
    {
        return "/api/v1/admin/organizations/{$organization}";
    }

    /** @return array<string, mixed> */
    private function page(string $organization, string $slug): array
    {
        $pages = $this->getJson($this->base($organization).'/pages')->assertOk()->json('data');

        return collect($pages)->firstWhere('slug', $slug);
    }

    private function publishSite(string $organization): void
    {
        $home = $this->page($organization, 'home');
        $this->postJson($this->base($organization)."/pages/{$home['id']}/publish")->assertOk();
        $this->postJson($this->base($organization).'/website/publish')->assertOk()->assertJsonPath('data.status', 'published');
    }

    private function upload(string $organization): string
    {
        return $this->post($this->base($organization).'/media', [
            'file' => UploadedFile::fake()->image('logo.png', 200, 100), 'title' => 'Logo', 'alt_text' => 'Logo',
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    }

    /** @param array<string, mixed> $overrides */
    private function savePage(string $organization, string $pageId, array $blocks, array $overrides = []): TestResponse
    {
        $current = $this->getJson($this->base($organization)."/pages/{$pageId}")->assertOk()->json('data');

        return $this->putJson($this->base($organization)."/pages/{$pageId}", [
            'lock_version' => $current['lock_version'], 'title' => $current['title'], 'is_visible' => true, 'blocks' => $blocks, ...$overrides,
        ]);
    }

    public function test_creating_an_organization_provisions_a_draft_website_with_default_pages(): void
    {
        $id = $this->create('acme-bank');
        $organization = Organization::query()->where('public_id', $id)->firstOrFail();

        $this->assertSame('draft', $organization->website->status);
        $this->assertNotNull($organization->branding);
        // New websites start with the Ceylon Rewards look.
        $branding = $organization->branding->refresh();
        $this->assertSame(['#050505', '#F5F5F7', 'cinzel', 'manrope', 'transparent', 'pill'], [
            $branding->color_background, $branding->color_text, $branding->heading_font,
            $branding->body_font, $branding->header_style, $branding->button_style,
        ]);
        $this->assertNotNull($organization->settings);
        $this->assertFalse((bool) $organization->settings->registration_enabled);
        $this->assertEqualsCanonicalizing(['home', 'partners', 'offers', 'membership', 'how-it-works', 'about'],
            $organization->pages()->pluck('slug')->all());
        $this->assertTrue($organization->pages()->where('status', 'draft')->count() === 6);
        $this->assertGreaterThan(0, $organization->navigationItems()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'organization_website.provisioned']);

        // The default pages follow the Ceylon Rewards website and pass the block schema.
        $schema = app(BlockSchema::class);
        foreach ($organization->pages as $page) {
            $schema->validate($page->blocks, $organization);
        }
        $home = $organization->pages()->where('slug', 'home')->firstOrFail();
        $this->assertSame('cr_hero', $home->blocks[0]['type']);
        $this->assertContains('cr_stats', array_column($home->blocks, 'type'));

        // Provisioning is idempotent.
        $this->artisan('organizations:provision-websites')->assertSuccessful();
        $this->assertSame(6, $organization->pages()->count());

        // Refreshing replaces only default pages nobody has edited.
        $about = $organization->pages()->where('slug', 'about')->firstOrFail();
        $about->forceFill(['blocks' => [], 'lock_version' => 2])->save();
        $organization->pages()->where('slug', 'offers')->update(['blocks' => '[]']);
        $this->artisan('organizations:provision-websites', ['--refresh-untouched' => true])->assertSuccessful();
        $this->assertSame([], $about->refresh()->blocks);
        $this->assertNotSame([], $organization->pages()->where('slug', 'offers')->firstOrFail()->blocks);
        $this->artisan('organizations:verify-migration')->assertSuccessful();

        // Applying the main-site design replaces the five main pages, even edited ones, as drafts.
        $home->forceFill(['blocks' => [], 'lock_version' => 3])->save();
        $this->artisan('organizations:apply-main-site-design', ['organization' => [$organization->slug], '--force' => true])
            ->assertSuccessful();
        $home->refresh();
        $this->assertSame('cr_hero', $home->blocks[0]['type']);
        $this->assertSame(4, $home->lock_version);
        $this->assertTrue($home->has_unpublished_changes);
        $this->assertSame([], $about->refresh()->blocks);

        // With --publish, a published page goes live with the new content at once.
        $home->forceFill(['status' => 'published', 'published_blocks' => [], 'blocks' => []])->save();
        $this->artisan('organizations:apply-main-site-design', ['organization' => [$organization->slug], '--force' => true, '--publish' => true])
            ->assertSuccessful();
        $home->refresh();
        $this->assertSame('cr_hero', $home->published_blocks[0]['type']);
        $this->assertFalse($home->has_unpublished_changes);
    }

    public function test_slugs_are_unique_and_reserved_routes_are_refused(): void
    {
        $this->create('acme-bank');
        $this->postJson('/api/v1/admin/organizations', ['slug' => 'acme-bank', 'name' => 'Duplicate'])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        foreach (['admin', 'login', 'partners', 'api', 'ceylon-rewards', '_next', 'sitemap-xml'] as $reserved) {
            $this->postJson('/api/v1/admin/organizations', ['slug' => $reserved, 'name' => 'Reserved'])
                ->assertUnprocessable()->assertJsonValidationErrors('slug');
        }
        foreach (['Upper-Case', 'bad slug', '-dash', 'a'] as $invalid) {
            $this->postJson('/api/v1/admin/organizations', ['slug' => $invalid, 'name' => 'Invalid'])
                ->assertUnprocessable()->assertJsonValidationErrors('slug');
        }
        // Without a slug one is generated from the name, never colliding.
        $this->postJson('/api/v1/admin/organizations', ['name' => 'Acme Bank'])->assertCreated()->assertJsonPath('data.slug', 'acme-bank-2');
    }

    public function test_platform_admin_cannot_create_or_suspend_organizations(): void
    {
        $id = $this->create('acme-bank');
        $platformAdmin = $this->admin('admin');
        $this->actingAsAdmin($platformAdmin)->postJson('/api/v1/admin/organizations', ['name' => 'Nope'])->assertForbidden();
        $this->postJson($this->base($id).'/website/status', ['status' => 'suspended'])->assertForbidden();
    }

    public function test_public_site_resolves_only_published_active_non_platform_websites(): void
    {
        $id = $this->create('acme-bank');
        $this->getJson('/api/v1/public/sites/acme-bank')->assertNotFound(); // draft
        $this->getJson('/api/v1/public/sites/unknown-org')->assertNotFound();
        $this->getJson('/api/v1/public/sites/ceylon-rewards')->assertNotFound(); // the platform is the root site
        $this->getJson('/api/v1/public/sites/ACME')->assertNotFound();

        $this->postJson($this->base($id).'/website/publish')->assertStatus(409)->assertJsonPath('code', 'home_page_unpublished');
        $this->publishSite($id);
        $this->getJson('/api/v1/public/sites/acme-bank')->assertOk()
            ->assertJsonPath('data.organization.slug', 'acme-bank')
            ->assertJsonPath('data.website.status', 'published');
        $this->getJson('/api/v1/public/sites/acme-bank/pages/home')->assertOk()->assertJsonPath('data.slug', 'home');
        $this->getJson('/api/v1/public/sites/acme-bank/pages/about')->assertNotFound(); // still a draft page
        $this->getJson('/api/v1/public/sites/acme-bank/membership')->assertOk()->assertJsonPath('data.registration_open', false);
        $this->getJson('/api/v1/public/sites')->assertOk()->assertJsonPath('data.0.slug', 'acme-bank');

        // Suspension takes the site down at once (cache bumped).
        $this->postJson($this->base($id).'/website/status', ['status' => 'suspended'])->assertOk();
        $this->getJson('/api/v1/public/sites/acme-bank')->assertNotFound();
        $this->postJson($this->base($id).'/website/publish')->assertStatus(409)->assertJsonPath('code', 'website_not_publishable');
        $this->postJson($this->base($id).'/website/status', ['status' => 'draft'])->assertOk();
        $this->postJson($this->base($id).'/website/publish')->assertOk();
        $this->getJson('/api/v1/public/sites/acme-bank')->assertOk();

        // A suspended organization takes its published site down too.
        $this->putJson($this->base($id), ['status' => 'suspended'])->assertOk();
        $this->getJson('/api/v1/public/sites/acme-bank')->assertNotFound();
    }

    public function test_drafts_stay_private_until_published_and_preview_shows_them(): void
    {
        $id = $this->create('acme-bank');
        $this->publishSite($id);
        $home = $this->page($id, 'home');
        $publicHeading = $this->getJson('/api/v1/public/sites/acme-bank/pages/home')->json('data.blocks.0.props.heading');

        $this->savePage($id, $home['id'], [['id' => 'hero-one', 'type' => 'hero', 'props' => ['heading' => 'Draft heading']]])
            ->assertOk()->assertJsonPath('data.has_unpublished_changes', true);
        $this->getJson('/api/v1/public/sites/acme-bank/pages/home')->assertJsonPath('data.blocks.0.props.heading', $publicHeading);
        $this->getJson($this->base($id).'/website/preview?page=home')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('data.page.blocks.0.props.heading', 'Draft heading');

        $this->postJson($this->base($id)."/pages/{$home['id']}/publish")->assertOk();
        $this->getJson('/api/v1/public/sites/acme-bank/pages/home')->assertJsonPath('data.blocks.0.props.heading', 'Draft heading');
        $this->postJson($this->base($id)."/pages/{$home['id']}/unpublish")->assertStatus(409);
        $this->deleteJson($this->base($id)."/pages/{$home['id']}")->assertStatus(409);
    }

    public function test_block_validation_rejects_unknown_types_unsafe_links_and_raw_html_fields(): void
    {
        $id = $this->create('acme-bank');
        $about = $this->page($id, 'about');
        $invalid = [
            [['id' => 'block-x1', 'type' => 'html', 'props' => ['html' => '<script>alert(1)</script>']]],
            [['id' => 'block-x1', 'type' => 'hero', 'props' => ['heading' => 'Hi', 'html' => '<b>x</b>']]],
            [['id' => 'block-x1', 'type' => 'hero', 'props' => ['heading' => 'Hi', 'primary_cta' => ['label' => 'Go', 'href' => 'javascript:alert(1)']]]],
            [['id' => 'block-x1', 'type' => 'hero', 'props' => ['heading' => 'Hi', 'primary_cta' => ['label' => 'Go', 'href' => '//evil.example']]]],
            [['id' => 'block-x1', 'type' => 'cta', 'props' => ['heading' => 'Hi']]], // required button
            [['id' => 'block-x1', 'type' => 'rich_text', 'props' => ['content' => [['type' => 'script', 'text' => 'x']]]]],
            [['id' => 'block-x1', 'type' => 'spacer', 'props' => ['size' => 'huge']]],
            [['id' => 'block-x1', 'type' => 'image', 'props' => ['image' => '01HZZZZZZZZZZZZZZZZZZZZZZZ']]], // not this organization's media
        ];
        foreach ($invalid as $blocks) {
            $this->savePage($id, $about['id'], $blocks)->assertUnprocessable();
        }
        $this->savePage($id, $about['id'], [
            ['id' => 'block-a1', 'type' => 'rich_text', 'props' => ['heading' => 'About', 'content' => [
                ['type' => 'paragraph', 'text' => '<b>Plain text only</b>'], ['type' => 'list', 'items' => ['One', 'Two']],
            ]]],
            ['id' => 'block-a2', 'type' => 'cta', 'props' => ['heading' => 'Join', 'button' => ['label' => 'Register', 'href' => '/acme-bank/membership']]],
            ['id' => 'block-a3', 'type' => 'faq', 'props' => ['items' => [['question' => 'Q?', 'answer' => 'A.']]]],
        ])->assertOk()->assertJsonPath('data.blocks.0.props.content.0.text', '<b>Plain text only</b>');
    }

    public function test_concurrent_page_edits_conflict_and_page_slugs_are_unique(): void
    {
        $id = $this->create('acme-bank');
        $about = $this->page($id, 'about');
        $stale = $this->getJson($this->base($id)."/pages/{$about['id']}")->json('data.lock_version');
        $this->savePage($id, $about['id'], [['id' => 'hero-first', 'type' => 'hero', 'props' => ['heading' => 'First']]])->assertOk();
        $this->putJson($this->base($id)."/pages/{$about['id']}", [
            'lock_version' => $stale, 'title' => 'About', 'is_visible' => true, 'blocks' => [],
        ])->assertStatus(409)->assertJsonPath('code', 'page_conflict');

        $this->postJson($this->base($id).'/pages', ['title' => 'Careers', 'slug' => 'careers'])->assertCreated();
        $this->postJson($this->base($id).'/pages', ['title' => 'Careers', 'slug' => 'careers'])->assertUnprocessable();
        $this->postJson($this->base($id).'/pages', ['title' => 'Home', 'slug' => 'home'])->assertUnprocessable();
        // The same page slug is fine in another organization.
        $other = $this->create('other-bank', 'Other Bank');
        $this->postJson($this->base($other).'/pages', ['title' => 'Careers', 'slug' => 'careers'])->assertCreated();
    }

    public function test_branding_accepts_only_known_fonts_valid_colours_and_own_media(): void
    {
        $id = $this->create('acme-bank');
        $other = $this->create('other-bank', 'Other Bank');
        $foreignMedia = $this->upload($other);
        $ownMedia = $this->upload($id);
        $branding = $this->getJson($this->base($id).'/branding')->assertOk()->json('data');
        $payload = [
            'colors' => $branding['colors'],
            'assets' => ['logo' => $ownMedia, 'logo_alt' => null, 'logo_dark' => null, 'favicon' => null],
            'heading_font' => 'poppins', 'body_font' => 'inter', 'nav_font' => null,
            'base_font_size' => 16, 'heading_scale' => 1.25, 'heading_weight' => 700, 'body_weight' => 400, 'border_radius' => 12,
            'header_style' => 'solid', 'footer_style' => 'dark', 'button_style' => 'pill', 'card_style' => 'shadow',
            'container_width' => 'standard', 'nav_layout' => 'left',
        ];
        $payload['colors']['primary'] = '#123ABC';
        $this->putJson($this->base($id).'/branding', $payload)->assertOk()
            ->assertJsonPath('data.colors.primary', '#123ABC')->assertJsonPath('data.typography.heading_font', 'poppins');

        $this->putJson($this->base($id).'/branding', [...$payload, 'heading_font' => 'comic-sans'])->assertUnprocessable();
        $this->putJson($this->base($id).'/branding', [...$payload, 'colors' => [...$payload['colors'], 'primary' => 'red; background:url(x)']])->assertUnprocessable();
        $this->putJson($this->base($id).'/branding', [...$payload, 'assets' => [...$payload['assets'], 'logo' => $foreignMedia]])->assertUnprocessable();

        // Media used by the branding cannot be deleted; unused media can.
        $this->deleteJson($this->base($id)."/media/{$ownMedia}")->assertStatus(409)->assertJsonPath('code', 'media_in_use');
        $this->deleteJson($this->base($other)."/media/{$foreignMedia}")->assertNoContent();
    }

    public function test_navigation_links_pages_or_safe_addresses_only(): void
    {
        $id = $this->create('acme-bank');
        $other = $this->create('other-bank', 'Other Bank');
        $about = $this->page($id, 'about');
        $foreignPage = $this->page($other, 'about');
        $item = static fn (array $target): array => ['label' => 'Link', 'placement' => 'header', 'is_visible' => true, 'open_in_new_tab' => false, ...$target];

        $this->putJson($this->base($id).'/navigation', ['items' => [
            $item(['page_id' => $about['id']]), $item(['url' => 'https://example.com']), $item(['url' => '/acme-bank/offers', 'placement' => 'footer']),
        ]])->assertOk();
        $this->putJson($this->base($id).'/navigation', ['items' => [$item(['url' => 'javascript:alert(1)'])]])->assertUnprocessable();
        $this->putJson($this->base($id).'/navigation', ['items' => [$item(['page_id' => $foreignPage['id']])]])->assertUnprocessable();
        $this->putJson($this->base($id).'/navigation', ['items' => [$item(['page_id' => $about['id'], 'url' => '/x'])]])->assertUnprocessable();
        $this->putJson($this->base($id).'/navigation', ['items' => array_fill(0, 21, $item(['url' => '/x']))])->assertUnprocessable();
    }

    public function test_organization_staff_cannot_reach_another_organizations_website(): void
    {
        $mine = $this->create('acme-bank');
        $theirs = $this->create('other-bank', 'Other Bank');
        $theirMedia = $this->upload($theirs);
        $theirAbout = $this->page($theirs, 'about');

        $editor = $this->admin('organization_content_manager');
        DB::table('organization_user_assignments')->insert([
            'organization_id' => Organization::query()->where('public_id', $mine)->value('id'), 'admin_user_id' => $editor->id,
            'role' => 'content_manager', 'assigned_by_user_id' => $this->super->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->actingAsAdmin($editor);
        $this->getJson($this->base($mine).'/pages')->assertOk();
        $this->getJson('/api/v1/admin/organizations')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/organization-websites')->assertOk()->assertJsonCount(1, 'data');

        foreach ([
            ['GET', '/pages'], ['GET', "/pages/{$theirAbout['id']}"], ['GET', '/branding'], ['GET', '/navigation'],
            ['GET', '/media'], ['GET', '/website'], ['GET', '/website/preview'], ['GET', ''], ['GET', '/memberships'],
            ['PUT', "/pages/{$theirAbout['id']}"], ['DELETE', "/media/{$theirMedia}"], ['POST', '/pages'],
        ] as [$method, $path]) {
            $status = $this->json($method, $this->base($theirs).$path, [])->status();
            $this->assertContains($status, [403, 404], "{$method} {$path} must not be reachable across tenants (got {$status})");
        }
        // Own organization, but a page id of another organization.
        $this->getJson($this->base($mine)."/pages/{$theirAbout['id']}")->assertNotFound();
        $this->deleteJson($this->base($mine)."/media/{$theirMedia}")->assertNotFound();
        // A content manager cannot publish the website or change its status.
        $this->postJson($this->base($mine).'/website/status', ['status' => 'suspended'])->assertForbidden();
        $this->assertSame(1, OrganizationPage::query()->where('public_id', $theirAbout['id'])->count());
    }

    public function test_customers_register_into_an_open_organization_and_see_its_scope(): void
    {
        $id = $this->create('acme-bank');
        $organization = Organization::query()->where('public_id', $id)->firstOrFail();
        $organization->settings->forceFill(['registration_enabled' => true])->save();
        $this->getJson('/api/v1/public/organizations')->assertOk()->assertJsonFragment(['slug' => 'acme-bank']);
        $this->publishSite($id);
        $this->getJson('/api/v1/public/sites/acme-bank/membership')->assertOk()
            ->assertJsonPath('data.registration_open', true)->assertJsonPath('data.register_path', '/register?organization=acme-bank');

        $this->postJson('/api/v1/public/organizations')->assertStatus(405);
        $this->assertDatabaseMissing('organizations', ['slug' => 'ceylon-rewards', 'is_platform' => false]);
    }
}
