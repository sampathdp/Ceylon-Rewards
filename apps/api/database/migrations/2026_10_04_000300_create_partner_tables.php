<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Partner network: partners, categories, locations (a partner has many), opening
 * hours, internal contacts, social links and gallery.
 *
 * Soft deletes are used only on `partners` and `partner_locations`: they are
 * referenced by history (verification logs, agreements) and publicly addressable,
 * so an accidental delete must be recoverable and old links must 404 cleanly.
 */
return new class extends Migration
{
    private const PLATFORMS = ['facebook', 'instagram', 'x', 'tiktok', 'youtube', 'linkedin', 'whatsapp', 'website'];

    public function up(): void
    {
        Schema::create('partner_categories', function (Blueprint $table) {
            $table->comment('Partner categories (dining, hotels, spas...). Partners reference these instead of repeating names.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_partner_categories_public_id');
            $table->string('slug', 80)->unique('uq_partner_categories_slug');
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->string('icon_key', 50)->nullable()->comment('Frontend icon identifier, not a file');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

        });

        Schema::create('partners', function (Blueprint $table) {
            $table->comment('A business in the partner network. Soft-deleted; one row regardless of how many locations or offers it has.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_partners_public_id');
            $table->string('slug', 120)->unique('uq_partners_slug')->comment('Public URL segment; stays reserved after soft delete');
            $table->string('business_name', 150);
            $table->string('legal_name', 200)->nullable();
            $table->text('description')->nullable();
            $table->string('website_url')->nullable();
            $table->string('status', 20)->default('draft')->comment('draft | active | inactive | suspended');
            $table->boolean('is_featured')->default(false);
            $table->foreignId('logo_media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->foreignId('cover_media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->dateTime('published_at')->nullable()->comment('First time the partner became active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'is_featured', 'business_name'], 'idx_partners_listing');
        });
        Check::in('partners', 'status', ['draft', 'active', 'inactive', 'suspended']);
        DB::statement('ALTER TABLE `partners` ADD FULLTEXT `ft_partners_search` (`business_name`, `description`)');

        Schema::create('partner_category_assignments', function (Blueprint $table) {
            $table->comment('Many-to-many partner <-> category, with at most one primary category per partner.');
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('partner_category_id')->constrained('partner_categories')->restrictOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unsignedTinyInteger('primary_slot')->nullable()->storedAs('IF(`is_primary` = 1, 1, NULL)')
                ->comment('Generated: 1 for the primary row, NULL otherwise; makes (partner_id, primary_slot) unique');

            $table->primary(['partner_id', 'partner_category_id']);
            $table->unique(['partner_id', 'primary_slot'], 'uq_partner_category_primary');
            $table->index(['partner_category_id', 'partner_id'], 'idx_partner_category_assignments_category');
        });

        Schema::create('partner_locations', function (Blueprint $table) {
            $table->comment('A physical outlet of a partner. Verifications are recorded per location.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_partner_locations_public_id');
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->string('name', 150)->comment('Branch name, e.g. "Galle Road"');
            $table->string('address_line')->nullable();
            $table->string('city', 100)->nullable();
            $table->foreignId('district_id')->constrained('districts')->restrictOnDelete();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('status', 20)->default('active')->comment('active | inactive');
            $table->boolean('is_primary')->default(false);
            $table->unsignedTinyInteger('primary_slot')->nullable()->storedAs('IF(`is_primary` = 1, 1, NULL)')
                ->comment('Generated; at most one primary location per partner');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['partner_id', 'primary_slot'], 'uq_partner_locations_primary');
            $table->index(['district_id', 'status'], 'idx_partner_locations_district_status');
        });
        Check::in('partner_locations', 'status', ['active', 'inactive']);
        Check::add('partner_locations', 'latitude', '`latitude` IS NULL OR `latitude` BETWEEN -90 AND 90');
        Check::add('partner_locations', 'longitude', '`longitude` IS NULL OR `longitude` BETWEEN -180 AND 180');

        Schema::create('partner_location_hours', function (Blueprint $table) {
            $table->comment('Opening intervals per location and weekday. A day with no rows is closed; a split day has two rows.');
            $table->id();
            $table->foreignId('partner_location_id')->constrained('partner_locations')->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday')->comment('ISO 8601: 1 = Monday ... 7 = Sunday');
            $table->time('opens_at');
            $table->time('closes_at')->comment('May be earlier than opens_at for hours past midnight');

            $table->unique(['partner_location_id', 'weekday', 'opens_at'], 'uq_partner_location_hours_slot');
        });
        Check::add('partner_location_hours', 'weekday', '`weekday` BETWEEN 1 AND 7');

        Schema::create('partner_contacts', function (Blueprint $table) {
            $table->comment('Internal business contacts for a partner. Never exposed publicly.');
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('role_title', 100)->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('partner_social_links', function (Blueprint $table) {
            $table->comment('A partner\'s public social profiles, one per platform.');
            $table->id();
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->string('platform', 20);
            $table->string('url');
            $table->timestamps();

            $table->unique(['partner_id', 'platform'], 'uq_partner_social_links_platform');
        });
        Check::in('partner_social_links', 'platform', self::PLATFORMS);

        Schema::create('partner_gallery_media', function (Blueprint $table) {
            $table->comment('Ordered gallery images of a partner (logo and cover are direct columns on partners).');
            $table->foreignId('partner_id')->constrained('partners')->cascadeOnDelete();
            $table->foreignId('media_file_id')->constrained('media_files')->restrictOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->primary(['partner_id', 'media_file_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_gallery_media');
        Schema::dropIfExists('partner_social_links');
        Schema::dropIfExists('partner_contacts');
        Schema::dropIfExists('partner_location_hours');
        Schema::dropIfExists('partner_locations');
        Schema::dropIfExists('partner_category_assignments');
        Schema::dropIfExists('partners');
        Schema::dropIfExists('partner_categories');
    }
};
