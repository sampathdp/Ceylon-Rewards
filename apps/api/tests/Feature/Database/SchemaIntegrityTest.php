<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Console\Commands\GenerateDatabaseDocs;
use App\Modules\Agreements\Enums\AgreementEventType;
use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Communication\Enums\ContactMessageKind;
use App\Modules\Communication\Enums\ContactMessageStatus;
use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Content\Enums\PageStatus;
use App\Modules\Content\Enums\SectionType;
use App\Modules\Discounts\Enums\DiscountRuleKind;
use App\Modules\Discounts\Enums\DiscountType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Media\Enums\MediaVisibility;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Enums\RenewalKind;
use App\Modules\Offers\Enums\OfferMediaRole;
use App\Modules\Partners\Enums\LocationStatus;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationResult;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Enums\SocialPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\AssertsDatabaseRules;
use Tests\TestCase;

/**
 * Structural rules every table must satisfy, checked against the real MySQL schema.
 * These tests are the safety net that stops a future migration from quietly
 * dropping an index, adding a cascade onto history, or leaving an undocumented index.
 */
class SchemaIntegrityTest extends TestCase
{
    use AssertsDatabaseRules;
    use RefreshDatabase;

    /** Tables whose rows are history: deleting a parent must never silently delete or detach them. */
    private const HISTORY_TABLES = [
        'memberships', 'membership_status_history', 'membership_renewals', 'membership_cards', 'membership_card_events',
        'verification_logs', 'audit_logs', 'authentication_events', 'partner_agreements', 'partner_agreement_events',
    ];

    /** @return list<string> */
    private function appTables(): array
    {
        $framework = GenerateDatabaseDocs::DOMAINS['Framework'];

        return array_values(array_filter(
            array_map(fn ($r) => $r->t, $this->infoSchema("SELECT TABLE_NAME t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'")),
            static fn (string $t): bool => ! in_array($t, $framework, true),
        ));
    }

    public function test_every_table_is_assigned_to_a_documented_domain(): void
    {
        $inDomains = array_merge(...array_values(GenerateDatabaseDocs::DOMAINS));
        $actual = array_map(fn ($r) => $r->t, $this->infoSchema("SELECT TABLE_NAME t FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'"));

        $this->assertSame([], array_values(array_diff($actual, $inDomains)), 'Tables missing from GenerateDatabaseDocs::DOMAINS');
        $this->assertSame([], array_values(array_diff($inDomains, $actual)), 'DOMAINS lists tables that do not exist');
    }

    public function test_every_table_is_innodb_utf8mb4_with_a_primary_key_and_a_comment(): void
    {
        foreach ($this->infoSchema("SELECT TABLE_NAME t, ENGINE e, TABLE_COLLATION c, TABLE_COMMENT m FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'") as $table) {
            $this->assertSame('InnoDB', $table->e, "{$table->t} engine");
            $this->assertStringStartsWith('utf8mb4', $table->c, "{$table->t} collation");
        }

        $withPk = array_map(fn ($r) => $r->t, $this->infoSchema("SELECT DISTINCT TABLE_NAME t FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = ? AND CONSTRAINT_TYPE = 'PRIMARY KEY'"));
        foreach ($this->appTables() as $table) {
            $this->assertContains($table, $withPk, "{$table} has no primary key");
        }

        foreach ($this->infoSchema("SELECT TABLE_NAME t, TABLE_COMMENT m FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'") as $table) {
            if (in_array($table->t, $this->appTables(), true)) {
                $this->assertNotSame('', $table->m, "{$table->t} has no table comment (the dictionary is generated from it)");
            }
        }
    }

    public function test_every_foreign_key_is_backed_by_an_index_with_the_fk_columns_leading(): void
    {
        $indexes = [];
        foreach ($this->infoSchema('SELECT TABLE_NAME t, INDEX_NAME i, COLUMN_NAME c FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX') as $r) {
            $indexes[$r->t][$r->i][] = $r->c;
        }

        $fks = [];
        foreach ($this->infoSchema('SELECT TABLE_NAME t, CONSTRAINT_NAME n, COLUMN_NAME c FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION') as $r) {
            $fks[$r->t][$r->n][] = $r->c;
        }

        $this->assertNotEmpty($fks);
        foreach ($fks as $table => $constraints) {
            foreach ($constraints as $name => $columns) {
                $covered = false;
                foreach ($indexes[$table] ?? [] as $indexColumns) {
                    if (array_slice($indexColumns, 0, count($columns)) === $columns) {
                        $covered = true;
                    }
                }
                $this->assertTrue($covered, "{$table}.{$name} (".implode(',', $columns).') has no covering index');
            }
        }
    }

    public function test_history_tables_never_cascade_or_null_out(): void
    {
        $rules = $this->infoSchema('SELECT TABLE_NAME t, CONSTRAINT_NAME n, DELETE_RULE d, UPDATE_RULE u FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ?');

        foreach ($rules as $rule) {
            if (in_array($rule->t, self::HISTORY_TABLES, true)) {
                $this->assertContains($rule->d, ['RESTRICT', 'NO ACTION'], "{$rule->t}.{$rule->n} must not {$rule->d} on delete");
            }
        }
    }

    public function test_cascade_is_limited_to_pure_child_rows(): void
    {
        $cascading = array_map(
            fn ($r) => $r->t.'->'.$r->r,
            $this->infoSchema("SELECT TABLE_NAME t, REFERENCED_TABLE_NAME r FROM information_schema.REFERENTIAL_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = ? AND DELETE_RULE = 'CASCADE'"),
        );
        sort($cascading);

        // Adding a cascade is a deliberate decision: update this list and justify it in the migration.
        $this->assertSame([
            'customer_access_tokens->users', // a mobile sign-in is meaningless without its account
            'discount_rules->partner_discounts',
            'membership_plan_benefits->membership_plans',
            'offer_media->partner_offers',
            'offer_media->special_offers',
            'organization_navigation_items->organization_pages', // a menu link to a deleted page goes with it
            'partner_category_assignments->partners',
            'partner_contacts->partners',
            'partner_discount_locations->partner_discounts',
            'partner_discount_locations->partner_locations',
            'partner_gallery_media->partners',
            'partner_location_hours->partner_locations',
            'partner_owners->partners', // an owner link means nothing without the business
            'partner_owners->users', // ...or without the account
            'partner_social_links->partners',
            'role_permissions->permissions',
            'role_permissions->roles',
            'special_offer_partners->special_offers',
            'website_sections->website_pages',
        ], $cascading);
    }

    public function test_soft_deletes_exist_only_where_justified(): void
    {
        $tables = array_map(fn ($r) => $r->t, $this->infoSchema("SELECT TABLE_NAME t FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = 'deleted_at' ORDER BY TABLE_NAME"));

        $this->assertSame(['partner_locations', 'partners'], $tables);
    }

    public function test_domain_instants_are_datetime_not_timestamp(): void
    {
        $offenders = [];
        foreach ($this->infoSchema("SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND DATA_TYPE = 'timestamp' AND COLUMN_NAME NOT IN ('created_at', 'updated_at', 'deleted_at')") as $r) {
            if (! in_array($r->t, GenerateDatabaseDocs::DOMAINS['Framework'], true)) {
                $offenders[] = "{$r->t}.{$r->c}";
            }
        }

        $this->assertSame([], $offenders, 'TIMESTAMP overflows in 2038; use DATETIME (UTC) for domain instants');
    }

    public function test_exposed_tables_have_a_unique_ulid_public_id(): void
    {
        $publicIds = $this->infoSchema("SELECT TABLE_NAME t, COLUMN_TYPE ty, COLUMN_KEY k FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND COLUMN_NAME = 'public_id'");

        $this->assertGreaterThan(15, count($publicIds));
        foreach ($publicIds as $c) {
            $this->assertSame('char(26)', $c->ty, $c->t);
            $this->assertSame('UNI', $c->k, "{$c->t}.public_id must be unique");
        }
    }

    public function test_every_secondary_index_is_named_and_documented(): void
    {
        $strategy = (string) file_get_contents(base_path('../../docs/database/INDEX-STRATEGY.md'));
        $undocumented = [];
        $unnamed = [];

        foreach ($this->infoSchema("SELECT DISTINCT TABLE_NAME t, INDEX_NAME i FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND INDEX_NAME <> 'PRIMARY'") as $r) {
            if (in_array($r->t, GenerateDatabaseDocs::DOMAINS['Framework'], true)) {
                continue;
            }
            $isFkBacking = str_ends_with($r->i, '_foreign') || str_ends_with($r->i, '_fk');
            $isUnique = str_starts_with($r->i, 'uq_');
            $isDocumentedIndex = str_starts_with($r->i, 'idx_') || str_starts_with($r->i, 'ft_');

            if (! $isFkBacking && ! $isUnique && ! $isDocumentedIndex) {
                $unnamed[] = "{$r->t}.{$r->i}";
            }
            if ($isDocumentedIndex && ! str_contains($strategy, "`{$r->i}`")) {
                $undocumented[] = $r->i;
            }
        }

        $this->assertSame([], $unnamed, 'Indexes must be named uq_*, idx_* or ft_*');
        $this->assertSame([], $undocumented, 'Add these indexes (with their purpose) to docs/database/INDEX-STRATEGY.md');
    }

    public function test_index_strategy_does_not_document_indexes_that_no_longer_exist(): void
    {
        $strategy = (string) file_get_contents(base_path('../../docs/database/INDEX-STRATEGY.md'));
        preg_match_all('/`((?:idx|ft)_[a-z0-9_]+)`/', $strategy, $m);
        $documented = array_unique($m[1]);

        $actual = array_map(fn ($r) => $r->i, $this->infoSchema('SELECT DISTINCT INDEX_NAME i FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ?'));

        $this->assertSame([], array_values(array_diff($documented, $actual)), 'INDEX-STRATEGY.md mentions indexes that do not exist');
    }

    public function test_status_check_constraints_match_the_php_enums(): void
    {
        $map = [
            ['users', 'status', UserStatus::class], ['users', 'type', UserType::class],
            ['media_files', 'visibility', MediaVisibility::class],
            ['memberships', 'status', MembershipStatus::class], ['membership_status_history', 'to_status', MembershipStatus::class],
            ['membership_renewals', 'kind', RenewalKind::class],
            ['membership_cards', 'status', CardStatus::class], ['membership_card_events', 'event', CardEventType::class],
            ['partners', 'status', PartnerStatus::class], ['partner_locations', 'status', LocationStatus::class],
            ['partner_social_links', 'platform', SocialPlatform::class], ['social_links', 'platform', SocialPlatform::class],
            ['partner_discounts', 'type', DiscountType::class], ['partner_discounts', 'status', LifecycleStatus::class],
            ['discount_rules', 'kind', DiscountRuleKind::class],
            ['partner_offers', 'status', LifecycleStatus::class], ['special_offers', 'status', LifecycleStatus::class],
            ['website_banners', 'status', LifecycleStatus::class], ['offer_media', 'role', OfferMediaRole::class],
            ['partner_agreements', 'status', AgreementStatus::class], ['partner_agreement_events', 'event', AgreementEventType::class],
            ['verification_logs', 'channel', VerificationChannel::class], ['verification_logs', 'result', VerificationResult::class],
            ['website_pages', 'status', PageStatus::class], ['website_sections', 'type', SectionType::class],
            ['contact_messages', 'kind', ContactMessageKind::class], ['contact_messages', 'status', ContactMessageStatus::class],
            ['notifications', 'channel', NotificationChannel::class], ['notifications', 'status', NotificationStatus::class],
            ['authentication_events', 'event', AuthenticationEventType::class],
        ];

        foreach ($map as [$table, $column, $enum]) {
            $rows = $this->infoSchema('SELECT cc.CHECK_CLAUSE c FROM information_schema.CHECK_CONSTRAINTS cc WHERE cc.CONSTRAINT_SCHEMA = ? AND cc.CONSTRAINT_NAME = ?', ["chk_{$table}_{$column}"]);
            $this->assertCount(1, $rows, "chk_{$table}_{$column} missing");

            preg_match_all("/'([a-z_]+)'/", str_replace("\\'", "'", $rows[0]->c), $m);
            $inDb = array_values(array_unique($m[1]));
            $inPhp = $enum::values();
            sort($inDb);
            sort($inPhp);

            $this->assertSame($inPhp, $inDb, "{$table}.{$column} CHECK differs from {$enum}");
        }
    }

    public function test_generated_database_docs_are_up_to_date(): void
    {
        $this->assertSame(0, Artisan::call('docs:database', ['--check' => true]), Artisan::output());
    }
}
