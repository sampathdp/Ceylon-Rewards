<?php

use App\Shared\Database\Check;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Website content, inbound/outbound communication, and the security trail.
 *
 * Authorship columns on content use SET NULL (editing history is not legal
 * history); audit and authentication tables RESTRICT so the actor can never be
 * detached from what they did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_pages', function (Blueprint $table) {
            $table->comment('Editable pages (about, privacy, terms...).');
            $table->id();
            $table->char('public_id', 26)->unique('uq_website_pages_public_id');
            $table->string('slug', 120)->unique('uq_website_pages_slug');
            $table->string('title', 200);
            $table->string('meta_title', 200)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('status', 20)->default('draft')->comment('draft | published | archived');
            $table->dateTime('published_at')->nullable();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
        Check::in('website_pages', 'status', ['draft', 'published', 'archived']);

        Schema::create('website_sections', function (Blueprint $table) {
            $table->comment('Ordered content blocks of a page.');
            $table->id();
            $table->foreignId('website_page_id')->constrained('website_pages')->cascadeOnDelete();
            $table->string('section_key', 60)->comment('Stable identifier the frontend renders by, e.g. "hero"');
            $table->string('type', 20)->comment('hero | text | cta | gallery');
            $table->string('heading', 200)->nullable();
            $table->text('body')->nullable()->comment('Sanitized markdown');
            $table->string('cta_label', 60)->nullable();
            $table->string('cta_url')->nullable();
            $table->foreignId('media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();

            $table->unique(['website_page_id', 'section_key'], 'uq_website_sections_key');
        });
        Check::in('website_sections', 'type', ['hero', 'text', 'cta', 'gallery']);

        Schema::create('website_banners', function (Blueprint $table) {
            $table->comment('Scheduled promotional banners per placement.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_website_banners_public_id');
            $table->string('placement', 40)->comment('e.g. home_hero, offers_top');
            $table->string('title', 150);
            $table->string('subtitle', 255)->nullable();
            $table->foreignId('media_file_id')->nullable()->constrained('media_files')->nullOnDelete();
            $table->string('cta_label', 60)->nullable();
            $table->string('cta_url')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->string('status', 20)->default('draft')->comment('draft | active | paused | expired');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

        });
        Check::in('website_banners', 'status', ['draft', 'active', 'paused', 'expired']);
        Check::add('website_banners', 'window', '`ends_at` IS NULL OR `starts_at` IS NULL OR `ends_at` > `starts_at`');

        Schema::create('website_settings', function (Blueprint $table) {
            $table->comment('Site-wide key/value settings (contact email, address, SEO defaults). Typed accessors live in code.');
            $table->string('setting_key', 100)->primary();
            $table->string('group', 50)->default('general');
            $table->text('value')->nullable();
            $table->boolean('is_public')->default(false)->comment('Safe to expose via the public API');
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

        });

        Schema::create('social_links', function (Blueprint $table) {
            $table->comment('The company\'s own social profiles for the site footer. Partner profiles are in partner_social_links.');
            $table->id();
            $table->string('platform', 20)->unique('uq_social_links_platform');
            $table->string('url');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Check::in('social_links', 'platform', ['facebook', 'instagram', 'x', 'tiktok', 'youtube', 'linkedin', 'whatsapp', 'website']);

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->comment('Messages submitted through the public contact / become-a-partner forms. Personal data: purged by the retention job.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_contact_messages_public_id');
            $table->string('kind', 20)->default('general')->comment('general | partner_enquiry');
            $table->string('name', 150);
            $table->string('email');
            $table->string('phone', 20)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message');
            $table->string('status', 20)->default('new')->comment('new | read | replied | spam | archived');
            $table->char('ip_hash', 64)->nullable();
            $table->foreignId('handled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('handled_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'idx_contact_messages_inbox');
        });
        Check::in('contact_messages', 'kind', ['general', 'partner_enquiry']);
        Check::in('contact_messages', 'status', ['new', 'read', 'replied', 'spam', 'archived']);

        Schema::create('notifications', function (Blueprint $table) {
            $table->comment('Outbound messages to users (email, SMS, in-app) with delivery state. Not Laravel\'s notifications table: no JSON payload, one row per channel.');
            $table->id();
            $table->char('public_id', 26)->unique('uq_notifications_public_id');
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('channel', 10)->comment('mail | sms | in_app');
            $table->string('type', 60)->comment('Template key, e.g. membership.activated');
            $table->string('subject', 200)->nullable();
            $table->text('body');
            $table->string('status', 10)->default('queued')->comment('queued | sent | failed');
            $table->string('failure_reason', 500)->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('read_at')->nullable()->comment('in_app only');
            $table->timestamps();

            $table->index(['user_id', 'channel', 'created_at'], 'idx_notifications_user_inbox');
            $table->index(['status', 'created_at'], 'idx_notifications_status');
        });
        Check::in('notifications', 'channel', ['mail', 'sms', 'in_app']);
        Check::in('notifications', 'status', ['queued', 'sent', 'failed']);

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->comment('Append-only record of important administrative changes: who, what, when, which entity. Snapshots hold only changed, non-secret fields.');
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->comment('NULL = system')->constrained('users')->restrictOnDelete();
            $table->string('action', 80)->comment('<entity>.<verb>, e.g. partner.updated');
            $table->string('subject_type', 60)->comment('Morph-map alias of the entity, e.g. partner');
            $table->unsignedBigInteger('subject_id')->comment('Internal id of the entity (not exposed). No FK: it spans many tables');
            $table->char('subject_public_id', 26)->nullable()->comment('Public ULID of the entity, the only subject identifier shown to admins');
            $table->json('old_values')->nullable()->comment('Permitted JSON use (ADR-0010): point-in-time snapshot');
            $table->json('new_values')->nullable();
            $table->char('request_id', 26)->nullable();
            $table->char('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['subject_type', 'subject_id', 'created_at'], 'idx_audit_logs_subject');
            $table->index(['actor_user_id', 'created_at'], 'idx_audit_logs_actor_time');
        });

        Schema::create('authentication_events', function (Blueprint $table) {
            $table->comment('Append-only login / MFA / password security events, for lockout decisions and investigations.');
            $table->id();
            $table->foreignId('user_id')->nullable()->comment('NULL when the attempted identifier matched no account')->constrained('users')->restrictOnDelete();
            $table->char('identifier_hash', 64)->nullable()->comment('HMAC of the attempted email, so unknown-user attacks can be rate-analysed without storing it');
            $table->string('event', 30)->comment('login_succeeded | login_failed | logout | password_reset_requested | password_changed | mfa_enrolled | mfa_failed | account_locked');
            $table->char('ip_hash', 64);
            $table->char('user_agent_hash', 64)->nullable();
            $table->dateTime('occurred_at')->useCurrent();

            $table->index(['user_id', 'occurred_at'], 'idx_authentication_events_user_time');
            $table->index(['identifier_hash', 'occurred_at'], 'idx_authentication_events_identifier_time');
            $table->index(['ip_hash', 'occurred_at'], 'idx_authentication_events_ip_time');
        });
        Check::in('authentication_events', 'event', ['login_succeeded', 'login_failed', 'logout', 'password_reset_requested', 'password_changed', 'mfa_enrolled', 'mfa_failed', 'account_locked']);
    }

    public function down(): void
    {
        Schema::dropIfExists('authentication_events');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('social_links');
        Schema::dropIfExists('website_settings');
        Schema::dropIfExists('website_banners');
        Schema::dropIfExists('website_sections');
        Schema::dropIfExists('website_pages');
    }
};
