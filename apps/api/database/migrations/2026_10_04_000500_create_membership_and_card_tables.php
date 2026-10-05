<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Memberships (the entitlement) and cards (the physical/digital credential).
 *
 * They are separate on purpose: a member keeps their membership when a card is
 * lost, blocked or replaced. Plans are never duplicated into memberships; the
 * price a member actually paid is an immutable row in `membership_renewals`.
 * Nothing in this migration is soft-deleted or cascaded: history must survive.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->comment('Sellable membership tiers. Current price lives here; what a member paid lives in membership_renewals. Deactivated, never deleted.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_membership_plans_public_id');
            $table->string('code', 40)->unique('uq_membership_plans_code');
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->unsignedSmallInteger('duration_months');
            $table->unsignedBigInteger('price_minor')->comment('Minor units (cents)');
            $table->char('currency', 3)->default('LKR');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

        });
        Check::add('membership_plans', 'duration', '`duration_months` > 0');

        Schema::create('membership_plan_benefits', function (Blueprint $table) {
            $table->comment('Bullet-point benefits displayed for a plan.');
            $table->id();
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->cascadeOnDelete();
            $table->string('body', 255);
            $table->unsignedSmallInteger('sort_order')->default(0);

            $table->index(['membership_plan_id', 'sort_order'], 'idx_membership_plan_benefits_order');
        });

        Schema::create('memberships', function (Blueprint $table) {
            $table->comment('A customer\'s entitlement to partner benefits under a plan. Never deleted; ends by status change.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_memberships_public_id');
            $table->string('membership_number', 20)->unique('uq_memberships_number')->comment('Printable member identifier. Not secret, not an authenticator.');
            $table->unsignedBigInteger('customer_id')->comment('users.id of a customer. FK targets customer_profiles, so only customer accounts qualify');
            $table->foreignId('membership_plan_id')->constrained('membership_plans')->restrictOnDelete();
            $table->string('status', 20)->default('pending')->comment('pending | active | expired | suspended | cancelled');
            $table->unsignedTinyInteger('live_slot')->nullable()->storedAs("IF(`status` IN ('pending', 'active', 'suspended'), 1, NULL)")
                ->comment('Generated; at most one live (pending/active/suspended) membership per customer');
            $table->dateTime('starts_at');
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->foreign('customer_id')->references('user_id')->on('customer_profiles')->restrictOnDelete();
            $table->unique(['customer_id', 'live_slot'], 'uq_memberships_customer_live');
            $table->index(['status', 'expires_at'], 'idx_memberships_status_expires');
        });
        Check::in('memberships', 'status', ['pending', 'active', 'expired', 'suspended', 'cancelled']);
        Check::add('memberships', 'window', '`expires_at` > `starts_at`');

        Schema::create('membership_status_history', function (Blueprint $table) {
            $table->comment('Append-only trail of every membership status change. Rows are never updated or deleted.');
            $table->id();
            $table->foreignId('membership_id')->constrained('memberships')->restrictOnDelete();
            $table->string('from_status', 20)->nullable()->comment('NULL for the creation row');
            $table->string('to_status', 20);
            $table->string('reason', 500)->nullable();
            $table->foreignId('changed_by_user_id')->nullable()->comment('NULL = system (scheduled job)')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['membership_id', 'created_at'], 'idx_membership_status_history_membership_time');
        });
        Check::in('membership_status_history', 'to_status', ['pending', 'active', 'expired', 'suspended', 'cancelled']);

        Schema::create('membership_renewals', function (Blueprint $table) {
            $table->comment('Immutable purchase/renewal record: the plan, price and term a member actually bought. This is the justified historical price snapshot.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_membership_renewals_public_id');
            $table->foreignId('membership_id')->constrained('memberships')->restrictOnDelete();
            $table->foreignId('membership_plan_id')->comment('Plan bought in this term (may differ from the current plan after an upgrade)')->constrained('membership_plans')->restrictOnDelete();
            $table->string('kind', 10)->comment('initial | renewal');
            $table->unsignedBigInteger('price_minor')->comment('Price actually charged, minor units');
            $table->char('currency', 3);
            $table->dateTime('previous_expires_at')->nullable()->comment('NULL for the initial purchase');
            $table->dateTime('new_expires_at');
            $table->dateTime('purchased_at');
            $table->foreignId('recorded_by_user_id')->nullable()->comment('Admin who recorded an offline payment; NULL for self-service')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['membership_id', 'purchased_at'], 'idx_membership_renewals_membership_time');
        });
        Check::in('membership_renewals', 'kind', ['initial', 'renewal']);
        Check::add('membership_renewals', 'extends', '`previous_expires_at` IS NULL OR `new_expires_at` > `previous_expires_at`');

        Schema::create('membership_cards', function (Blueprint $table) {
            $table->comment('A physical or digital card issued against a membership. Replaced cards stay as history. Secret credential is stored only as a hash.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_membership_cards_public_id');
            $table->foreignId('membership_id')->constrained('memberships')->restrictOnDelete();
            $table->char('card_number', 16)->unique('uq_membership_cards_number')->comment('Printed on the card; Luhn check digit; not secret');
            $table->char('credential_hash', 64)->unique('uq_membership_cards_credential')->comment('SHA-256 of the random token encoded in QR/NFC. The token itself is never stored and carries no personal data');
            $table->char('credential_hint', 4)->comment('Last 4 characters of the token, for support lookups');
            $table->string('status', 20)->default('pending')->comment('pending | active | blocked | lost | replaced');
            // Only ACTIVE counts, so a replacement can be issued (pending) while the old card is
            // still active, then swapped in one transaction: old -> replaced, new -> active.
            $table->unsignedTinyInteger('live_slot')->nullable()->storedAs("IF(`status` = 'active', 1, NULL)")
                ->comment('Generated; at most one ACTIVE card per membership');
            $table->foreignId('replaced_by_card_id')->nullable()->constrained('membership_cards')->restrictOnDelete();
            $table->dateTime('issued_at');
            $table->dateTime('activated_at')->nullable();
            $table->timestamps();

            $table->unique(['membership_id', 'live_slot'], 'uq_membership_cards_membership_live');
        });
        Check::in('membership_cards', 'status', ['pending', 'active', 'blocked', 'lost', 'replaced']);
        Check::add('membership_cards', 'replaced_link', "(`status` = 'replaced') = (`replaced_by_card_id` IS NOT NULL)");

        Schema::create('membership_card_events', function (Blueprint $table) {
            $table->comment('Append-only lifecycle trail of a card (issue, activate, block, lost, replace). Rows are never updated or deleted.');
            $table->id();
            $table->foreignId('membership_card_id')->constrained('membership_cards')->restrictOnDelete();
            $table->string('event', 30)->comment('issued | activated | blocked | unblocked | marked_lost | replaced | credential_rotated');
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->foreignId('related_card_id')->nullable()->comment('The other card in a replacement')->constrained('membership_cards')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->comment('NULL = system')->constrained('users')->restrictOnDelete();
            $table->string('reason', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['membership_card_id', 'created_at'], 'idx_membership_card_events_card_time');
        });
        Check::in('membership_card_events', 'event', ['issued', 'activated', 'blocked', 'unblocked', 'marked_lost', 'replaced', 'credential_rotated']);

        Schema::create('verification_logs', function (Blueprint $table) {
            $table->comment('One row per card verification attempt, successful or not. Append-only, high volume, never cascaded or deleted except by the retention job.');
            $table->id();
            $table->foreignId('membership_card_id')->nullable()->comment('NULL when the presented token matched no card (the token itself is never stored)')->constrained('membership_cards')->restrictOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('partners')->restrictOnDelete();
            $table->foreignId('partner_location_id')->nullable()->constrained('partner_locations')->restrictOnDelete();
            $table->string('channel', 10)->comment('qr | nfc | manual');
            $table->string('result', 30)->comment('valid | expired | inactive_membership | card_not_active | not_found | rate_limited | malformed');
            $table->char('ip_hash', 64)->comment('HMAC of the client IP; raw IPs are not stored');
            $table->dateTime('verified_at', 3);

            $table->index(['membership_card_id', 'verified_at'], 'idx_verification_logs_card_time');
            $table->index(['partner_id', 'verified_at'], 'idx_verification_logs_partner_time');
            $table->index('verified_at', 'idx_verification_logs_time');
            $table->index(['result', 'verified_at'], 'idx_verification_logs_result_time');
        });
        Check::in('verification_logs', 'channel', ['qr', 'nfc', 'manual']);
        Check::in('verification_logs', 'result', ['valid', 'expired', 'inactive_membership', 'card_not_active', 'not_found', 'rate_limited', 'malformed']);
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_logs');
        Schema::dropIfExists('membership_card_events');
        Schema::dropIfExists('membership_cards');
        Schema::dropIfExists('membership_renewals');
        Schema::dropIfExists('membership_status_history');
        Schema::dropIfExists('memberships');
        Schema::dropIfExists('membership_plan_benefits');
        Schema::dropIfExists('membership_plans');
    }
};
