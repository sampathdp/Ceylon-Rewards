<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Organizations\Support\BlockSchema;
use App\Modules\Organizations\Support\SafeLink;
use App\Modules\Organizations\Support\Slugs;
use Tests\TestCase;

/** Contracts the web app depends on: reserved slugs, the font library and the block types. */
class OrganizationContractTest extends TestCase
{
    private const WEB = __DIR__.'/../../../web/src';

    public function test_reserved_slugs_match_the_web_app_exactly(): void
    {
        $ts = (string) file_get_contents(self::WEB.'/lib/org-site/reserved.ts');
        preg_match('/RESERVED_SLUGS = \[(.*?)\] as const/s', $ts, $block);
        preg_match_all('/"([^"]+)"/', $block[1] ?? '', $names);
        $web = $names[1];
        $api = config('organizations.reserved_slugs');
        sort($web);
        sort($api);

        $this->assertSame($api, $web, 'apps/web/src/lib/org-site/reserved.ts must list exactly config/organizations.php reserved_slugs');
        foreach (['admin', 'api', 'partners', 'ceylon-rewards', 'login'] as $slug) {
            $this->assertTrue(Slugs::isReserved($slug), $slug);
        }
    }

    public function test_every_font_of_the_library_has_a_web_face(): void
    {
        $theme = (string) file_get_contents(self::WEB.'/lib/org-site/theme.ts');
        foreach (config('organizations.fonts') as $font) {
            $this->assertMatchesRegularExpression('/"?'.preg_quote($font, '/').'"?: /', $theme, "theme.ts has no face for font {$font}");
        }
    }

    public function test_every_block_type_has_a_web_renderer_and_editor(): void
    {
        // Main-site section blocks (cr_*) are rendered by MainSiteBlocks.tsx, the others by Blocks.tsx.
        $renderer = file_get_contents(self::WEB.'/components/org-site/Blocks.tsx')
            .file_get_contents(self::WEB.'/components/org-site/MainSiteBlocks.tsx');
        $editor = (string) file_get_contents(self::WEB.'/admin/views/organizations/PageEditorView.tsx');
        foreach (BlockSchema::types() as $type) {
            $this->assertStringContainsString("case \"{$type}\"", $renderer, "No web renderer for {$type}");
            $this->assertMatchesRegularExpression('/\b'.$type.': \{/', $editor, "PageEditorView.tsx cannot edit {$type}");
        }
    }

    public function test_safe_links_refuse_script_and_protocol_relative_addresses(): void
    {
        foreach (['https://example.com/a?b=1', 'http://example.com', 'mailto:a@example.com', 'tel:+94112345678', '#top', '/acme/offers'] as $ok) {
            $this->assertTrue(SafeLink::valid($ok), $ok);
        }
        foreach (['javascript:alert(1)', 'JAVASCRIPT:alert(1)', 'data:text/html,x', '//evil.example', '/\\evil', 'https://', 'vbscript:x', '/a b', "/a\nb", ''] as $bad) {
            $this->assertFalse(SafeLink::valid($bad), $bad);
        }
    }
}
