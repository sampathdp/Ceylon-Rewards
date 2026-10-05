<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What members get (discounts), how it is promoted (offers) and the contract that
 * allows it (agreements).
 *
 * No soft deletes here: lifecycle is expressed by `status` plus the date window,
 * and expired rows are kept as history. Expiry is applied by the
 * `offers:expire` / `discounts:expire` commands AND filtered by date in the
 * `active()` scopes, so a missed run never shows an expired offer.
 */
return new class extends Migration
{
    private const LIFECYCLE = ['draft', 'active', 'paused', 'expired'];

    public function up(): void
    {
        Schema::create('partner_discounts', function (Blueprint $table) {
            $table->comment('A benefit a partner gives members. Typed so percentage, fixed-amount and custom benefits share one table.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_partner_discounts_public_id');
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('type', 20)->comment('percentage | fixed_amount | custom_benefit');
            $table->decimal('percent_value', 5, 2)->nullable()->comment('Set when type = percentage');
            $table->unsignedBigInteger('fixed_amount_minor')->nullable()->comment('Minor units (cents); set when type = fixed_amount');
            $table->char('currency', 3)->nullable()->comment('ISO 4217; required with fixed_amount_minor');
            $table->string('benefit_description', 500)->nullable()->comment('Set when type = custom_benefit, e.g. "Free dessert with any main"');
            $table->string('status', 20)->default('draft');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();

            $table->index(['partner_id', 'status'], 'idx_partner_discounts_partner_status');
        });
        Check::in('partner_discounts', 'type', ['percentage', 'fixed_amount', 'custom_benefit']);
        Check::in('partner_discounts', 'status', self::LIFECYCLE);
        Check::add('partner_discounts', 'value_matches_type', "(`type` = 'percentage' AND `percent_value` IS NOT NULL AND `percent_value` > 0 AND `percent_value` <= 100 AND `fixed_amount_minor` IS NULL AND `benefit_description` IS NULL)"
            ." OR (`type` = 'fixed_amount' AND `fixed_amount_minor` IS NOT NULL AND `fixed_amount_minor` > 0 AND `currency` IS NOT NULL AND `percent_value` IS NULL AND `benefit_description` IS NULL)"
            ." OR (`type` = 'custom_benefit' AND `benefit_description` IS NOT NULL AND `percent_value` IS NULL AND `fixed_amount_minor` IS NULL)");
        Check::add('partner_discounts', 'window', '`ends_at` IS NULL OR `ends_at` > `starts_at`');

        Schema::create('partner_discount_locations', function (Blueprint $table) {
            $table->comment('Optional restriction of a discount to specific outlets. No rows = valid at every location.');
            $table->foreignId('partner_discount_id')->constrained('partner_discounts')->cascadeOnDelete();
            $table->foreignId('partner_location_id')->constrained('partner_locations')->cascadeOnDelete();

            $table->primary(['partner_discount_id', 'partner_location_id']);
        });

        Schema::create('discount_rules', function (Blueprint $table) {
            $table->comment('Optional conditions on a discount (minimum spend, cap, weekdays, free-text exclusion). Kept as typed rows, not a JSON blob, so they stay queryable.');
            $table->id();
            $table->foreignId('partner_discount_id')->constrained('partner_discounts')->cascadeOnDelete();
            $table->string('kind', 20)->comment('min_spend | max_discount | weekday | note');
            $table->unsignedBigInteger('amount_minor')->nullable()->comment('min_spend and max_discount, minor units in the discount currency');
            $table->unsignedTinyInteger('weekday')->nullable()->comment('weekday rule: ISO 1-7 on which the discount applies');
            $table->string('note', 500)->nullable()->comment('note rule: human-readable condition');
            $table->timestamps();

        });
        Check::in('discount_rules', 'kind', ['min_spend', 'max_discount', 'weekday', 'note']);
        Check::add('discount_rules', 'value_matches_kind', "(`kind` IN ('min_spend', 'max_discount') AND `amount_minor` IS NOT NULL)"
            ." OR (`kind` = 'weekday' AND `weekday` BETWEEN 1 AND 7)"
            ." OR (`kind` = 'note' AND `note` IS NOT NULL)");

        Schema::create('partner_offers', function (Blueprint $table) {
            $table->comment('A promotion run by one partner, shown on the website.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_partner_offers_public_id');
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('partner_discount_id')->nullable()->comment('The discount this offer promotes, if any')
                ->constrained('partner_discounts')->nullOnDelete();
            $table->string('title', 150);
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('cta_label', 60)->nullable();
            $table->string('cta_url')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'is_featured', 'display_order'], 'idx_partner_offers_listing');
            $table->index(['partner_id', 'status'], 'idx_partner_offers_partner_status');
        });
        Check::in('partner_offers', 'status', self::LIFECYCLE);
        Check::add('partner_offers', 'window', '`ends_at` IS NULL OR `ends_at` > `starts_at`');
        Check::add('partner_offers', 'cta_pair', '(`cta_label` IS NULL) = (`cta_url` IS NULL)');

        Schema::create('special_offers', function (Blueprint $table) {
            $table->comment('Platform-run campaigns (seasonal, launch, card-holder days) that are not owned by a single partner.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_special_offers_public_id');
            $table->string('slug', 120)->unique('uq_special_offers_slug');
            $table->string('title', 150);
            $table->string('summary', 300)->nullable();
            $table->text('description')->nullable();
            $table->string('cta_label', 60)->nullable();
            $table->string('cta_url')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_featured')->default(false);
            $table->unsignedSmallInteger('display_order')->default(0);
            $table->timestamps();

            $table->index(['status', 'is_featured', 'display_order'], 'idx_special_offers_listing');
        });
        Check::in('special_offers', 'status', self::LIFECYCLE);
        Check::add('special_offers', 'window', '`ends_at` IS NULL OR `ends_at` > `starts_at`');
        Check::add('special_offers', 'cta_pair', '(`cta_label` IS NULL) = (`cta_url` IS NULL)');

        Schema::create('special_offer_partners', function (Blueprint $table) {
            $table->comment('Partners taking part in a platform campaign.');
            $table->foreignId('special_offer_id')->constrained('special_offers')->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();

            $table->primary(['special_offer_id', 'partner_id']);
        });

        Schema::create('offer_media', function (Blueprint $table) {
            $table->comment('Images attached to a partner offer OR a special offer (exactly one). Two real FKs instead of a polymorphic pair, so integrity is enforced.');
            $table->id();
            $table->foreignId('partner_offer_id')->nullable()->constrained('partner_offers')->cascadeOnDelete();
            $table->foreignId('special_offer_id')->nullable()->constrained('special_offers')->cascadeOnDelete();
            $table->foreignId('media_file_id')->constrained('media_files')->restrictOnDelete();
            $table->string('role', 10)->default('gallery')->comment('cover | gallery');
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->unique(['partner_offer_id', 'media_file_id'], 'uq_offer_media_partner_offer');
            $table->unique(['special_offer_id', 'media_file_id'], 'uq_offer_media_special_offer');
        });
        Check::in('offer_media', 'role', ['cover', 'gallery']);
        Check::add('offer_media', 'one_owner', '(`partner_offer_id` IS NOT NULL) + (`special_offer_id` IS NOT NULL) = 1');

        Schema::create('partner_agreements', function (Blueprint $table) {
            $table->comment('The commercial agreement under which a partner takes part. History is preserved: agreements are never deleted.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_partner_agreements_public_id');
            $table->foreignId('partner_id')->constrained('partners')->restrictOnDelete();
            $table->string('reference', 50)->unique('uq_partner_agreements_reference')->comment('Human contract reference');
            $table->string('status', 20)->default('draft')->comment('draft | active | expired | terminated');
            $table->unsignedTinyInteger('active_slot')->nullable()->storedAs("IF(`status` = 'active', 1, NULL)")
                ->comment('Generated; at most one active agreement per partner');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->string('signed_by_name', 150)->nullable()->comment('Partner signatory; contract data, not a user account');
            $table->foreignId('document_media_file_id')->nullable()->comment('Signed PDF on the private disk')
                ->constrained('media_files')->restrictOnDelete();
            $table->dateTime('terminated_at')->nullable();
            $table->string('termination_reason', 500)->nullable();
            $table->timestamps();

            $table->unique(['partner_id', 'active_slot'], 'uq_partner_agreements_active');
        });
        Check::in('partner_agreements', 'status', ['draft', 'active', 'expired', 'terminated']);
        Check::add('partner_agreements', 'window', '`ends_at` IS NULL OR `starts_at` IS NULL OR `ends_at` > `starts_at`');
        Check::add('partner_agreements', 'terminated_has_date', "`status` <> 'terminated' OR `terminated_at` IS NOT NULL");

        Schema::create('partner_agreement_events', function (Blueprint $table) {
            $table->comment('Append-only history of an agreement (status changes, document replacements). Rows are never updated or deleted.');
            $table->id();
            $table->foreignId('partner_agreement_id')->constrained('partner_agreements')->restrictOnDelete();
            $table->string('event', 30)->comment('created | activated | expired | terminated | amended | document_replaced');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('actor_user_id')->nullable()->comment('NULL = system (scheduled job)')->constrained('users')->restrictOnDelete();
            $table->string('note', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['partner_agreement_id', 'created_at'], 'idx_partner_agreement_events_agreement_time');
        });
        Check::in('partner_agreement_events', 'event', ['created', 'activated', 'expired', 'terminated', 'amended', 'document_replaced']);
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_agreement_events');
        Schema::dropIfExists('partner_agreements');
        Schema::dropIfExists('offer_media');
        Schema::dropIfExists('special_offer_partners');
        Schema::dropIfExists('special_offers');
        Schema::dropIfExists('partner_offers');
        Schema::dropIfExists('discount_rules');
        Schema::dropIfExists('partner_discount_locations');
        Schema::dropIfExists('partner_discounts');
    }
};
