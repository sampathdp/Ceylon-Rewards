<?php

declare(strict_types=1);

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Organization-first platform (docs/PROGRAMME_TO_ORGANIZATION_MIGRATION_PLAN.md).
 *
 * Additive: every legacy row and column is kept. Programmes are mapped to organizations through the new
 * unique membership_programmes.organization_id, then each programme-owned row receives organization_id.
 * The general Ceylon Rewards programme becomes the platform organization. Website tables are created and
 * each migrated organization receives a draft website and branding copied from its programme; pages and
 * navigation are provisioned by `php artisan organizations:provision-websites`.
 *
 * Values are literals on purpose: the migration must keep meaning what it meant when written.
 */
return new class extends Migration
{
    /** Renamed tables: old => new. */
    private const RENAMES = [
        'programme_user_assignments' => 'organization_user_assignments',
        'programme_partner_assignments' => 'organization_partner_assignments',
        'programme_offer_assignments' => 'organization_offer_assignments',
        'programme_employee_records' => 'organization_employee_records',
        'programme_imports' => 'organization_employee_imports',
        'programme_import_rows' => 'organization_employee_import_rows',
        'programme_vehicle_records' => 'application_vehicle_records',
    ];

    /** Permission renames: old => new (custom roles keep their grants). */
    private const PERMISSIONS = [
        'programmes.view' => ['organizations.view', 'organizations'],
        'programmes.manage' => ['organizations.manage', 'organizations'],
        'corporate-reports.view' => ['organization-reports.view', 'organization-reports'],
        'corporate-memberships.view' => ['organization-memberships.view', 'organization-memberships'],
    ];

    public function up(): void
    {
        $this->organizations();
        $this->mapProgrammes();
        $this->membershipSettings();
        $this->ownerColumns();
        $this->renameOperationalTables();
        $this->websiteTables();
        $this->migrateWebsites();
        $this->renamePermissions();
    }

    private function organizations(): void
    {
        Schema::rename('corporate_organizations', 'organizations');
        DB::statement('ALTER TABLE `organizations` RENAME INDEX `uq_corporate_organizations_public_id` TO `uq_organizations_public_id`');
        DB::statement('ALTER TABLE `organizations` RENAME INDEX `uq_corporate_organizations_slug` TO `uq_organizations_slug`');
        DB::statement('ALTER TABLE `organizations` COMMENT = \'Tenants: each owns its membership configuration, website, plans, applications and assignments. Never hard-deleted.\'');
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('legal_name', 200)->nullable()->after('name');
            $table->string('email', 190)->nullable()->after('description');
            $table->string('phone', 40)->nullable()->after('email');
            $table->string('website_url', 255)->nullable()->after('phone');
            $table->string('address', 500)->nullable()->after('website_url');
            $table->boolean('is_platform')->default(false)->after('status')
                ->comment('The general Ceylon Rewards scheme: owns the root site, never served at /{slug}.');
            $table->foreignId('created_by_user_id')->nullable()->after('is_platform')->constrained('users')->nullOnDelete();
            $table->index(['status', 'name'], 'idx_organizations_status_name');
        });
    }

    /** Every programme becomes exactly one organization; the map is membership_programmes.organization_id. */
    private function mapProgrammes(): void
    {
        Schema::table('membership_programmes', function (Blueprint $table): void {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->restrictOnDelete();
            $table->unique('organization_id', 'uq_membership_programmes_organization');
        });

        $claimed = [];
        $platformAssigned = false;
        foreach (DB::table('membership_programmes')->orderBy('id')->get() as $programme) {
            $owner = $programme->corporate_organization_id;
            if ($owner === null && ! $platformAssigned) {
                $target = $this->platformOrganization($programme);
                $platformAssigned = true;
            } elseif ($owner !== null && ! isset($claimed[$owner])) {
                $target = (int) $owner;
            } else {
                // A second programme of one organization (or a second ownerless one): split, never merge.
                $target = DB::table('organizations')->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'slug' => $this->freeSlug($programme->slug),
                    'name' => $programme->name,
                    'description' => $programme->description,
                    'status' => $programme->status,
                    'is_platform' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            $claimed[$target] = true;
            DB::table('membership_programmes')->where('id', $programme->id)->update(['organization_id' => $target]);
        }
        if (! $platformAssigned) {
            // No general programme existed: the platform organization is still required (root site, open plans).
            $this->platformOrganization((object) ['description' => null]);
        }
    }

    private function platformOrganization(object $programme): int
    {
        if (DB::table('organizations')->where('slug', 'ceylon-rewards')->exists()) {
            throw new RuntimeException('An organization already uses the reserved slug "ceylon-rewards"; rename it before migrating.');
        }

        return DB::table('organizations')->insertGetId([
            'public_id' => (string) Str::ulid(),
            'slug' => 'ceylon-rewards',
            'name' => 'Ceylon Rewards',
            'description' => $programme->description,
            'status' => 'active',
            'is_platform' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function freeSlug(string $base): string
    {
        $base = substr($base, 0, 54);
        $slug = $base;
        for ($n = 2; DB::table('organizations')->where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    private function membershipSettings(): void
    {
        Schema::create('organization_membership_settings', function (Blueprint $table): void {
            $table->comment('Membership policy of an organization (formerly the programme): registration, number format, validity, SLA, eligibility.');
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->boolean('registration_enabled')->default(false);
            $table->string('number_prefix', 12);
            $table->unsignedTinyInteger('number_padding')->default(4);
            $table->unsignedBigInteger('next_number')->default(1)->comment('Locked and incremented when allocating a printable membership number.');
            $table->unsignedSmallInteger('validity_months')->default(12);
            $table->unsignedSmallInteger('approval_sla_working_hours')->default(48);
            $table->json('eligibility_fields')->nullable()->comment('Validated field definitions; no arbitrary code or expressions.');
            $table->json('landing_content')->nullable();
            $table->json('benefits')->nullable();
            $table->text('terms')->nullable();
            $table->timestamps();
            $table->unique('organization_id', 'uq_organization_membership_settings_organization');
            $table->unique('number_prefix', 'uq_organization_membership_settings_prefix');
        });
        Check::add('organization_membership_settings', 'padding', '`number_padding` BETWEEN 3 AND 8');
        Check::add('organization_membership_settings', 'validity', '`validity_months` BETWEEN 1 AND 120');

        foreach (DB::table('membership_programmes')->orderBy('id')->get() as $p) {
            DB::table('organization_membership_settings')->insert([
                'organization_id' => $p->organization_id,
                'registration_enabled' => $p->registration_enabled,
                'number_prefix' => $p->number_prefix,
                'number_padding' => $p->number_padding,
                'next_number' => $p->next_number,
                'validity_months' => $p->validity_months,
                'approval_sla_working_hours' => $p->approval_sla_working_hours,
                'eligibility_fields' => $p->eligibility_fields,
                'landing_content' => $p->landing_content,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        // Organizations that never had a programme: closed registration, a fresh unique prefix.
        $without = DB::table('organizations')->whereNotIn('id', DB::table('organization_membership_settings')->select('organization_id'))->get();
        foreach ($without as $organization) {
            DB::table('organization_membership_settings')->insert([
                'organization_id' => $organization->id,
                'registration_enabled' => (bool) $organization->is_platform,
                'number_prefix' => $this->freePrefix($organization->slug),
                'number_padding' => 4,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function freePrefix(string $slug): string
    {
        $code = strtoupper(substr((string) preg_replace('/[^a-z0-9]/', '', $slug), 0, 6)) ?: 'ORG';
        $prefix = 'CR/'.$code.'/';
        for ($n = 2; DB::table('organization_membership_settings')->where('number_prefix', $prefix)->exists(); $n++) {
            $prefix = 'CR/'.substr($code, 0, 4).$n.'/';
        }

        return $prefix;
    }

    private function ownerColumns(): void
    {
        Schema::disableForeignKeyConstraints();
        $platform = (int) DB::table('organizations')->where('is_platform', true)->value('id');

        foreach (['customer_profiles' => 'idx_customer_profiles_organization', 'membership_plans' => 'idx_membership_plans_organization_active',
            'memberships' => 'idx_memberships_organization_status_expiry', 'membership_applications' => 'idx_membership_applications_organization_queue'] as $table => $index) {
            Schema::table($table, function (Blueprint $t) use ($table, $index): void {
                $t->foreignId('organization_id')->nullable()->after('membership_programme_id')->constrained('organizations')->restrictOnDelete();
                match ($table) {
                    'membership_plans' => $t->index(['organization_id', 'is_active'], $index),
                    'memberships' => $t->index(['organization_id', 'status', 'expires_at'], $index),
                    'membership_applications' => $t->index(['organization_id', 'status', 'submitted_at'], $index),
                    default => $t->index('organization_id', $index),
                };
            });
            $this->backfill($table);
        }
        // Rows that never had a programme belong to the general scheme, as they always did.
        DB::table('membership_plans')->whereNull('organization_id')->update(['organization_id' => $platform]);
        DB::table('memberships')->whereNull('organization_id')->update(['organization_id' => DB::raw(
            '(SELECT p.organization_id FROM membership_plans p WHERE p.id = memberships.membership_plan_id)'
        )]);
        Schema::table('membership_plans', fn (Blueprint $t) => $t->unsignedBigInteger('organization_id')->nullable(false)->change());
        Schema::table('memberships', fn (Blueprint $t) => $t->unsignedBigInteger('organization_id')->nullable(false)->change());
        Schema::table('membership_applications', function (Blueprint $t): void {
            $t->unsignedBigInteger('organization_id')->nullable(false)->change();
            $t->unsignedBigInteger('membership_programme_id')->nullable()->change();
        });
        Schema::enableForeignKeyConstraints();
    }

    /** Sets organization_id from the programme map wherever membership_programme_id is set. */
    private function backfill(string $table): void
    {
        DB::statement("UPDATE `{$table}` t JOIN `membership_programmes` p ON p.id = t.membership_programme_id SET t.organization_id = p.organization_id WHERE t.organization_id IS NULL");
    }

    private function renameOperationalTables(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::RENAMES as $old => $new) {
            Schema::rename($old, $new);
        }

        foreach (['organization_user_assignments', 'organization_partner_assignments', 'organization_offer_assignments',
            'organization_employee_records', 'organization_employee_imports'] as $table) {
            Schema::table($table, function (Blueprint $t): void {
                $t->foreignId('organization_id')->nullable()->after('id')->constrained('organizations')->restrictOnDelete();
            });
            $this->backfill($table);
            Schema::table($table, function (Blueprint $t): void {
                $t->unsignedBigInteger('organization_id')->nullable(false)->change();
                $t->unsignedBigInteger('membership_programme_id')->nullable()->change();
            });
        }

        Schema::table('organization_user_assignments', function (Blueprint $t): void {
            $t->unique(['organization_id', 'admin_user_id'], 'uq_organization_user_assignment');
            $t->index(['admin_user_id', 'organization_id'], 'idx_organization_user_assignment_scope');
        });
        DB::statement('ALTER TABLE `organization_user_assignments` DROP CHECK `chk_programme_user_assignments_role`');
        Check::in('organization_user_assignments', 'role', ['corporate_admin', 'hr', 'content_manager']);
        Schema::table('organization_partner_assignments', fn (Blueprint $t) => $t->unique(['organization_id', 'partner_id'], 'uq_organization_partner_assignment'));
        Schema::table('organization_offer_assignments', fn (Blueprint $t) => $t->unique(['organization_id', 'partner_offer_id'], 'uq_organization_offer_assignment'));
        Schema::table('organization_employee_records', function (Blueprint $t): void {
            $t->unique(['organization_id', 'employee_number'], 'uq_organization_employee_number');
            $t->index(['organization_id', 'status'], 'idx_organization_employee_status');
            $t->index(['organization_id', 'customer_id'], 'idx_organization_employee_customer');
        });
        Schema::table('organization_employee_imports', function (Blueprint $t): void {
            $t->index(['organization_id', 'created_at'], 'idx_organization_employee_imports_history');
        });
        Schema::enableForeignKeyConstraints();
    }

    private function websiteTables(): void
    {
        Schema::create('organization_media', function (Blueprint $table): void {
            $table->comment('Organization-owned media library entries (website images, logos).');
            $table->id();
            $table->char('public_id', 26)->unique('uq_organization_media_public_id');
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->foreignId('media_file_id')->constrained('media_files')->restrictOnDelete();
            $table->string('title', 120)->nullable();
            $table->string('alt_text', 250)->nullable();
            $table->foreignId('uploaded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique('media_file_id', 'uq_organization_media_file');
            $table->index(['organization_id', 'created_at'], 'idx_organization_media_library');
        });

        Schema::create('organization_websites', function (Blueprint $table): void {
            $table->comment('The public website of an organization, served at /{organization slug}.');
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('display_name', 150);
            $table->string('tagline', 200)->nullable();
            $table->string('default_language', 10)->default('en');
            $table->string('contact_email', 190)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('contact_address', 500)->nullable();
            $table->json('social_links')->nullable();
            $table->string('seo_title', 150)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->unsignedInteger('content_version')->default(1)->comment('Incremented on every public change; part of the public cache key.');
            $table->dateTime('published_at')->nullable();
            $table->foreignId('published_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique('organization_id', 'uq_organization_websites_organization');
            $table->index('status', 'idx_organization_websites_status');
        });
        Check::in('organization_websites', 'status', ['draft', 'published', 'suspended', 'archived']);

        Schema::create('organization_branding', function (Blueprint $table): void {
            $table->comment('Design tokens of an organization website; fonts and styles come from allow-lists.');
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            foreach (['logo', 'logo_alt', 'logo_dark', 'favicon'] as $slot) {
                $table->foreignId($slot.'_media_id')->nullable()->constrained('organization_media')->nullOnDelete();
            }
            $colors = ['primary' => '#14263D', 'secondary' => '#F2D59B', 'accent' => '#C8A24A', 'background' => '#FFFFFF',
                'surface' => '#F6F4EF', 'text' => '#14181F', 'text_muted' => '#5B6270', 'button' => '#14263D', 'link' => '#1D4E89'];
            foreach ($colors as $name => $default) {
                $table->char('color_'.$name, 7)->default($default);
            }
            $table->string('heading_font', 40)->default('playfair-display');
            $table->string('body_font', 40)->default('inter');
            $table->string('nav_font', 40)->nullable();
            $table->unsignedTinyInteger('base_font_size')->default(16);
            $table->decimal('heading_scale', 3, 2)->default(1.25);
            $table->unsignedSmallInteger('heading_weight')->default(700);
            $table->unsignedSmallInteger('body_weight')->default(400);
            $table->string('header_style', 20)->default('solid');
            $table->string('footer_style', 20)->default('columns');
            $table->string('button_style', 20)->default('solid');
            $table->unsignedTinyInteger('border_radius')->default(10);
            $table->string('card_style', 20)->default('bordered');
            $table->string('container_width', 20)->default('standard');
            $table->string('nav_layout', 20)->default('left');
            $table->timestamps();
            $table->unique('organization_id', 'uq_organization_branding_organization');
        });
        Check::add('organization_branding', 'font_size', '`base_font_size` BETWEEN 14 AND 20');
        Check::add('organization_branding', 'radius', '`border_radius` <= 24');

        Schema::create('organization_pages', function (Blueprint $table): void {
            $table->comment('Website pages. Draft blocks are edited; published_blocks is the snapshot the public sees.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_organization_pages_public_id');
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('slug', 60);
            $table->string('template', 20)->default('custom');
            $table->string('title', 150);
            $table->string('seo_title', 150)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->foreignId('og_image_media_id')->nullable()->constrained('organization_media')->nullOnDelete();
            $table->json('blocks')->nullable();
            $table->json('published_blocks')->nullable();
            $table->string('published_title', 150)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('has_unpublished_changes')->default(true);
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedInteger('lock_version')->default(1);
            $table->dateTime('published_at')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['organization_id', 'slug'], 'uq_organization_pages_slug');
            $table->index(['organization_id', 'status', 'sort_order'], 'idx_organization_pages_listing');
        });
        Check::in('organization_pages', 'status', ['draft', 'published']);
        Check::in('organization_pages', 'template', ['home', 'partners', 'offers', 'membership', 'how_it_works', 'about', 'custom']);

        Schema::create('organization_navigation_items', function (Blueprint $table): void {
            $table->comment('Header and footer menu of an organization website.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_organization_navigation_items_public_id');
            $table->foreignId('organization_id')->constrained('organizations')->restrictOnDelete();
            $table->string('placement', 10)->default('header');
            $table->string('label', 40);
            $table->foreignId('organization_page_id')->nullable()->constrained('organization_pages')->cascadeOnDelete();
            $table->string('url', 500)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['organization_id', 'placement', 'sort_order'], 'idx_organization_navigation_order');
        });
        Check::in('organization_navigation_items', 'placement', ['header', 'footer']);
        Check::add('organization_navigation_items', 'target', '(`organization_page_id` IS NULL) <> (`url` IS NULL)');
    }

    /** Draft website + branding (programme colours and logo) for every non-platform organization. */
    private function migrateWebsites(): void
    {
        $programmes = DB::table('membership_programmes')->get()->keyBy('organization_id');
        foreach (DB::table('organizations')->where('is_platform', false)->get() as $organization) {
            $programme = $programmes[$organization->id] ?? null;
            DB::table('organization_websites')->insert([
                'organization_id' => $organization->id, 'status' => 'draft',
                'display_name' => $organization->name, 'tagline' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $logo = null;
            if ($programme !== null && $programme->logo_media_file_id !== null) {
                $logo = DB::table('organization_media')->insertGetId([
                    'public_id' => (string) Str::ulid(), 'organization_id' => $organization->id,
                    'media_file_id' => $programme->logo_media_file_id, 'title' => 'Logo',
                    'alt_text' => $organization->name.' logo',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
            DB::table('organization_branding')->insert(array_filter([
                'organization_id' => $organization->id,
                'logo_media_id' => $logo,
                'color_primary' => $programme?->primary_color,
                'color_button' => $programme?->primary_color,
                'color_secondary' => $programme?->secondary_color,
                'created_at' => now(), 'updated_at' => now(),
            ], static fn ($v): bool => $v !== null));
        }
    }

    private function renamePermissions(): void
    {
        foreach (self::PERMISSIONS as $old => [$new, $group]) {
            if (! DB::table('permissions')->where('name', $new)->exists()) {
                DB::table('permissions')->where('name', $old)->update(['name' => $new, 'group' => $group]);
            }
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach (self::PERMISSIONS as $old => [$new]) {
            if (! DB::table('permissions')->where('name', $old)->exists()) {
                DB::table('permissions')->where('name', $new)->update(['name' => $old, 'group' => explode('.', $old)[0]]);
            }
        }

        Schema::dropIfExists('organization_navigation_items');
        Schema::dropIfExists('organization_pages');
        Schema::dropIfExists('organization_branding');
        Schema::dropIfExists('organization_websites');
        Schema::dropIfExists('organization_media');

        $scoped = ['organization_user_assignments', 'organization_partner_assignments', 'organization_offer_assignments',
            'organization_employee_records', 'organization_employee_imports'];
        foreach ($scoped as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropForeign(['organization_id']));
        }
        Schema::table('organization_employee_imports', fn (Blueprint $t) => $t->dropIndex('idx_organization_employee_imports_history'));
        Schema::table('organization_employee_records', function (Blueprint $t): void {
            $t->dropUnique('uq_organization_employee_number');
            $t->dropIndex('idx_organization_employee_status');
            $t->dropIndex('idx_organization_employee_customer');
        });
        Schema::table('organization_offer_assignments', fn (Blueprint $t) => $t->dropUnique('uq_organization_offer_assignment'));
        Schema::table('organization_partner_assignments', fn (Blueprint $t) => $t->dropUnique('uq_organization_partner_assignment'));
        Schema::table('organization_user_assignments', function (Blueprint $t): void {
            $t->dropUnique('uq_organization_user_assignment');
            $t->dropIndex('idx_organization_user_assignment_scope');
        });
        DB::statement('ALTER TABLE `organization_user_assignments` DROP CHECK `chk_organization_user_assignments_role`');
        DB::statement("ALTER TABLE `organization_user_assignments` ADD CONSTRAINT `chk_programme_user_assignments_role` CHECK (`role` IN ('corporate_admin', 'hr'))");

        foreach ($scoped as $table) {
            Schema::table($table, function (Blueprint $t): void {
                $t->dropColumn('organization_id');
                $t->unsignedBigInteger('membership_programme_id')->nullable(false)->change();
            });
        }
        foreach (array_reverse(self::RENAMES, true) as $old => $new) {
            Schema::rename($new, $old);
        }

        Schema::table('membership_applications', fn (Blueprint $t) => $t->unsignedBigInteger('membership_programme_id')->nullable(false)->change());
        foreach (['membership_applications' => 'idx_membership_applications_organization_queue', 'memberships' => 'idx_memberships_organization_status_expiry',
            'membership_plans' => 'idx_membership_plans_organization_active', 'customer_profiles' => 'idx_customer_profiles_organization'] as $table => $index) {
            Schema::table($table, function (Blueprint $t) use ($index): void {
                $t->dropForeign(['organization_id']);
                $t->dropIndex($index);
                $t->dropColumn('organization_id');
            });
        }

        Schema::dropIfExists('organization_membership_settings');

        Schema::table('membership_programmes', function (Blueprint $t): void {
            $t->dropForeign(['organization_id']);
            $t->dropUnique('uq_membership_programmes_organization');
            $t->dropColumn('organization_id');
        });
        // The platform organization is removed; organizations created by a split are kept (harmless rows).
        DB::table('organizations')->where('is_platform', true)->delete();
        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropIndex('idx_organizations_status_name');
            $table->dropConstrainedForeignId('created_by_user_id');
            $table->dropColumn(['legal_name', 'email', 'phone', 'website_url', 'address', 'is_platform']);
        });
        DB::statement('ALTER TABLE `organizations` RENAME INDEX `uq_organizations_public_id` TO `uq_corporate_organizations_public_id`');
        DB::statement('ALTER TABLE `organizations` RENAME INDEX `uq_organizations_slug` TO `uq_corporate_organizations_slug`');
        Schema::rename('organizations', 'corporate_organizations');
        Schema::enableForeignKeyConstraints();
    }
};
