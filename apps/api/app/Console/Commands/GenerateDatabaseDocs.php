<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Regenerates the schema-derived documentation from the live database so the docs
 * can never drift from the migrations:
 *
 *   docs/database/DATABASE-DICTIONARY.md   (fully generated)
 *   docs/database/ERD.md                   (only the block between the erd markers)
 *
 * Run after migrating:  php artisan docs:database
 * A test fails if a table is missing from DOMAINS, and CI diffs the output.
 */
#[Signature('docs:database {--check : Fail instead of writing when the committed docs are stale}')]
#[Description('Regenerate DATABASE-DICTIONARY.md and the ERD diagrams from the current schema')]
class GenerateDatabaseDocs extends Command
{
    /** @var array<string, list<string>> */
    public const DOMAINS = [
        'Geography' => ['provinces', 'districts'],
        'Identity' => ['users', 'customer_profiles', 'admin_profiles', 'password_reset_tokens', 'login_otps', 'customer_access_tokens'],
        'Authorization' => ['roles', 'permissions', 'role_permissions', 'user_roles'],
        'Media' => ['media_files'],
        'Membership' => ['membership_plans', 'membership_plan_benefits', 'memberships', 'membership_status_history', 'membership_renewals'],
        'Organizations' => ['organizations', 'organization_membership_settings', 'organization_user_assignments', 'organization_partner_assignments', 'organization_offer_assignments', 'organization_employee_records', 'organization_employee_imports', 'organization_employee_import_rows', 'organization_invites', 'membership_programmes'],
        'Organization websites' => ['organization_websites', 'organization_branding', 'organization_pages', 'organization_navigation_items', 'organization_media'],
        'Applications' => ['membership_applications', 'membership_application_events', 'application_documents', 'application_vehicle_records'],
        'Cards' => ['membership_cards', 'membership_card_events', 'card_batches', 'card_assignments'],
        'Partners' => ['partner_categories', 'partners', 'partner_category_assignments', 'partner_locations', 'partner_location_hours', 'partner_contacts', 'partner_owners', 'partner_social_links', 'partner_gallery_media'],
        'Discounts' => ['partner_discounts', 'partner_discount_locations', 'discount_rules'],
        'Offers' => ['partner_offers', 'special_offers', 'special_offer_partners', 'offer_media'],
        'Agreements' => ['partner_agreements', 'partner_agreement_events'],
        'Verification' => ['verification_logs'],
        'Content' => ['website_pages', 'website_sections', 'website_banners', 'website_settings', 'social_links'],
        'Communication' => ['contact_messages', 'notifications', 'newsletter_subscriptions'],
        'Security' => ['audit_logs', 'authentication_events'],
        'Framework' => ['cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'migrations'],
    ];

    public function handle(): int
    {
        $schema = (string) DB::connection()->getDatabaseName();
        $tables = $this->tables($schema);

        $dictionary = $this->dictionary($tables);
        $erd = $this->erd($tables);

        $dir = base_path('../../docs/database');
        $erdPath = $dir.'/ERD.md';
        $dictPath = $dir.'/DATABASE-DICTIONARY.md';

        $erdFile = (string) file_get_contents($erdPath);
        $newErdFile = (string) preg_replace_callback(
            '/<!-- BEGIN:erd -->.*<!-- END:erd -->/s',
            static fn (): string => "<!-- BEGIN:erd -->\n{$erd}\n<!-- END:erd -->",
            $erdFile,
        );

        if ($this->option('check')) {
            $stale = ! is_file($dictPath) || file_get_contents($dictPath) !== $dictionary || $newErdFile !== $erdFile;
            if ($stale) {
                $this->components->error('Database docs are stale. Run: php artisan docs:database');

                return self::FAILURE;
            }
            $this->components->info('Database docs are up to date.');

            return self::SUCCESS;
        }

        file_put_contents($dictPath, $dictionary);
        file_put_contents($erdPath, $newErdFile);
        $this->components->info('Wrote DATABASE-DICTIONARY.md and updated ERD.md ('.count($tables).' tables).');

        return self::SUCCESS;
    }

    /**
     * @return array<string, array{comment: string, columns: list<array<string, mixed>>, fks: list<array<string, mixed>>, indexes: array<string, array{unique: bool, columns: list<string>}>, checks: array<string, string>}>
     */
    private function tables(string $schema): array
    {
        $tables = [];

        foreach (DB::select('SELECT TABLE_NAME AS t, TABLE_COMMENT AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = \'BASE TABLE\' ORDER BY TABLE_NAME', [$schema]) as $row) {
            $tables[$row->t] = ['comment' => (string) $row->c, 'columns' => [], 'fks' => [], 'indexes' => [], 'checks' => []];
        }

        foreach (DB::select('SELECT TABLE_NAME t, COLUMN_NAME c, COLUMN_TYPE ty, IS_NULLABLE n, COLUMN_DEFAULT d, COLUMN_KEY k, EXTRA e, GENERATION_EXPRESSION g, COLUMN_COMMENT cm FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, ORDINAL_POSITION', [$schema]) as $r) {
            $tables[$r->t]['columns'][] = ['name' => $r->c, 'type' => $r->ty, 'null' => $r->n === 'YES', 'default' => $r->d, 'key' => $r->k, 'extra' => $r->e, 'generated' => $r->g, 'comment' => $r->cm];
        }

        foreach (DB::select('SELECT TABLE_NAME t, INDEX_NAME i, NON_UNIQUE nu, COLUMN_NAME c, INDEX_TYPE ty FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX', [$schema]) as $r) {
            $tables[$r->t]['indexes'][$r->i]['unique'] = ((int) $r->nu) === 0;
            $tables[$r->t]['indexes'][$r->i]['type'] = $r->ty;
            $tables[$r->t]['indexes'][$r->i]['columns'][] = $r->c;
        }

        $fks = [];
        foreach (DB::select('SELECT k.TABLE_NAME t, k.CONSTRAINT_NAME n, k.COLUMN_NAME c, k.REFERENCED_TABLE_NAME rt, k.REFERENCED_COLUMN_NAME rc, r.DELETE_RULE dr, r.UPDATE_RULE ur FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME AND r.TABLE_NAME = k.TABLE_NAME WHERE k.TABLE_SCHEMA = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY k.TABLE_NAME, k.CONSTRAINT_NAME, k.ORDINAL_POSITION', [$schema]) as $r) {
            $fks[$r->t][$r->n]['ref'] = $r->rt;
            $fks[$r->t][$r->n]['delete'] = $r->dr;
            $fks[$r->t][$r->n]['update'] = $r->ur;
            $fks[$r->t][$r->n]['cols'][] = $r->c;
            $fks[$r->t][$r->n]['refcols'][] = $r->rc;
        }
        foreach ($fks as $table => $list) {
            foreach ($list as $name => $fk) {
                $tables[$table]['fks'][] = ['name' => $name] + $fk;
            }
        }

        foreach (DB::select('SELECT tc.TABLE_NAME t, cc.CONSTRAINT_NAME n, cc.CHECK_CLAUSE c FROM information_schema.CHECK_CONSTRAINTS cc JOIN information_schema.TABLE_CONSTRAINTS tc ON tc.CONSTRAINT_SCHEMA = cc.CONSTRAINT_SCHEMA AND tc.CONSTRAINT_NAME = cc.CONSTRAINT_NAME WHERE cc.CONSTRAINT_SCHEMA = ? AND tc.CONSTRAINT_TYPE = \'CHECK\' ORDER BY tc.TABLE_NAME, cc.CONSTRAINT_NAME', [$schema]) as $r) {
            $tables[$r->t]['checks'][$r->n] = (string) $r->c;
        }

        return $tables;
    }

    /** @param  array<string, array<string, mixed>>  $tables */
    private function dictionary(array $tables): string
    {
        $out = "# Database Dictionary\n\n";
        $out .= "> GENERATED by `php artisan docs:database` from the live schema. Do not edit by hand: change the migration (table and column comments live there) and regenerate.\n\n";
        $out .= 'Engine MySQL 8.x, InnoDB, `utf8mb4`. Timestamps are UTC. '.count($tables)." tables.\n\n";
        $out .= "Legend: **PK** primary key, **UQ** unique index, **MUL** non-unique index (leading column), **STORED** generated column. FK actions: `RESTRICT` blocks deletion, `CASCADE` removes children, `SET NULL` detaches.\n\n";

        $out .= "## Tables by domain\n\n";
        foreach (self::DOMAINS as $domain => $names) {
            $out .= "- **{$domain}**: ".implode(', ', array_map(static fn (string $t): string => "[`{$t}`](#{$t})", array_filter($names, static fn ($t) => isset($tables[$t]))))."\n";
        }
        $out .= "\n";

        foreach (self::DOMAINS as $domain => $names) {
            $out .= "---\n\n## Domain: {$domain}\n\n";
            foreach ($names as $name) {
                if (! isset($tables[$name])) {
                    continue;
                }
                $out .= $this->tableSection($name, $tables[$name]);
            }
        }

        return $out;
    }

    /** @param  array<string, mixed>  $t */
    private function tableSection(string $name, array $t): string
    {
        $out = "### {$name}\n\n";
        if ($t['comment'] !== '') {
            $out .= $t['comment']."\n\n";
        }

        $out .= "| Column | Type | Null | Default | Key | Notes |\n| --- | --- | --- | --- | --- | --- |\n";
        foreach ($t['columns'] as $c) {
            $notes = [];
            if ($c['generated']) {
                $notes[] = 'STORED';
            }
            if (str_contains((string) $c['extra'], 'auto_increment')) {
                $notes[] = 'auto-increment';
            }
            if ($c['comment'] !== '') {
                $notes[] = $this->cell((string) $c['comment']);
            }
            $default = $c['default'] === null ? ($c['null'] ? 'NULL' : '') : '`'.$c['default'].'`';
            $out .= sprintf("| `%s` | `%s` | %s | %s | %s | %s |\n", $c['name'], $c['type'], $c['null'] ? 'yes' : 'no', $this->cell($default), $c['key'], implode('. ', $notes));
        }

        if ($t['fks']) {
            $out .= "\n**Foreign keys**\n\n| Columns | References | On delete | On update |\n| --- | --- | --- | --- |\n";
            foreach ($t['fks'] as $fk) {
                $out .= sprintf("| `%s` | `%s(%s)` | %s | %s |\n", implode('`, `', $fk['cols']), $fk['ref'], implode(', ', $fk['refcols']), $fk['delete'], $fk['update']);
            }
        }

        $out .= "\n**Indexes and unique constraints**\n\n| Name | Columns | Kind |\n| --- | --- | --- |\n";
        foreach ($t['indexes'] as $iname => $idx) {
            $kind = $iname === 'PRIMARY' ? 'PRIMARY KEY' : ($idx['unique'] ? 'UNIQUE' : (($idx['type'] ?? '') === 'FULLTEXT' ? 'FULLTEXT' : 'INDEX'));
            $out .= sprintf("| `%s` | `%s` | %s |\n", $iname, implode('`, `', $idx['columns']), $kind);
        }

        if ($t['checks']) {
            $out .= "\n**Check constraints**\n\n| Name | Rule |\n| --- | --- |\n";
            foreach ($t['checks'] as $cname => $clause) {
                $out .= sprintf("| `%s` | `%s` |\n", $cname, $this->cell($clause));
            }
        }

        return $out."\n";
    }

    /** @param  array<string, array<string, mixed>>  $tables */
    private function erd(array $tables): string
    {
        $out = '';

        foreach (self::DOMAINS as $domain => $names) {
            if ($domain === 'Framework') {
                continue;
            }
            $out .= "#### {$domain}\n\n```mermaid\nerDiagram\n";
            $related = [];

            foreach ($names as $name) {
                $t = $tables[$name];
                $out .= "    {$name} {\n";
                foreach ($t['columns'] as $c) {
                    $keys = [];
                    if ($c['key'] === 'PRI') {
                        $keys[] = 'PK';
                    }
                    foreach ($t['fks'] as $fk) {
                        if (in_array($c['name'], $fk['cols'], true)) {
                            $keys[] = 'FK';
                            break;
                        }
                    }
                    if ($c['key'] === 'UNI') {
                        $keys[] = 'UK';
                    }
                    $type = Str::before((string) $c['type'], ' ');
                    $type = preg_replace('/[^A-Za-z0-9_]/', '_', $type);
                    $out .= '        '.$type.' '.$c['name'].($keys ? ' '.implode(',', array_unique($keys)) : '')."\n";
                }
                $out .= "    }\n";
            }

            foreach ($tables as $child => $t) {
                foreach ($t['fks'] as $fk) {
                    $parent = $fk['ref'];
                    if (! in_array($child, $names, true) && ! in_array($parent, $names, true)) {
                        continue;
                    }
                    $related[$child] = $related[$parent] = true;
                    $nullable = ! empty(array_filter($t['columns'], static fn ($c) => in_array($c['name'], $fk['cols'], true) && $c['null']));
                    $unique = false;
                    foreach ($t['indexes'] as $idx) {
                        if ($idx['unique'] && $idx['columns'] === $fk['cols']) {
                            $unique = true;
                        }
                    }
                    $left = $nullable ? '|o' : '||';
                    $right = $unique ? 'o|' : 'o{';
                    $out .= sprintf("    %s %s--%s %s : \"%s\"\n", $parent, $left, $right, $child, implode('+', $fk['cols']));
                }
            }

            foreach (array_keys($related) as $ext) {
                if (! in_array($ext, $names, true)) {
                    $out .= "    {$ext} {\n        bigint id PK\n    }\n";
                }
            }

            $out .= "```\n\n";
        }

        return rtrim($out);
    }

    private function cell(string $text): string
    {
        return str_replace(['|', "\n"], ['\\|', ' '], $text);
    }
}
