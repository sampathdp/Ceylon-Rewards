<?php

declare(strict_types=1);

namespace Tests\Feature\Database;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Communication\Models\ContactMessage;
use App\Modules\Communication\Models\Notification;
use App\Modules\Content\Actions\ExpireBanners;
use App\Modules\Content\Models\SocialLink;
use App\Modules\Content\Models\WebsiteBanner;
use App\Modules\Content\Models\WebsitePage;
use App\Modules\Content\Models\WebsiteSetting;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Models\AuthenticationEvent;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Enums\SocialPlatform;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Concerns\AssertsDatabaseRules;
use Tests\TestCase;

class ContentCommunicationAndSecurityTest extends TestCase
{
    use AssertsDatabaseRules;
    use RefreshDatabase;

    public function test_media_files_store_metadata_only(): void
    {
        $file = MediaFile::factory()->create();

        foreach (['content', 'data', 'blob', 'binary', 'base64'] as $col) {
            $this->assertFalse(Schema::hasColumn('media_files', $col), "media_files must not have {$col}");
        }
        $blobs = DB::select("SELECT COLUMN_NAME c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND DATA_TYPE LIKE '%blob'", [DB::connection()->getDatabaseName()]);
        $this->assertSame([], $blobs, 'no BLOB columns anywhere in the schema');

        $this->assertDatabaseRejects(fn () => MediaFile::factory()->create(['disk' => $file->disk, 'path' => $file->path]), 'same object twice');
        $this->assertDatabaseRejects(fn () => DB::table('media_files')->where('id', $file->id)->update(['visibility' => 'secret']), 'visibility');
    }

    public function test_pages_own_their_sections(): void
    {
        $page = WebsitePage::factory()->create();
        $page->sections()->create(['section_key' => 'hero', 'type' => 'hero', 'sort_order' => 1]);
        $page->sections()->create(['section_key' => 'intro', 'type' => 'text', 'sort_order' => 2]);

        $this->assertCount(2, $page->sections);
        $this->assertDatabaseRejects(fn () => $page->sections()->create(['section_key' => 'hero', 'type' => 'cta']), 'duplicate section key');
        $this->assertDatabaseRejects(fn () => DB::table('website_sections')->insert(['website_page_id' => $page->id, 'section_key' => 'x', 'type' => 'carousel']), 'section type');
        $this->assertDatabaseRejects(fn () => WebsitePage::factory()->create(['slug' => $page->slug]), 'page slug');

        $page->delete();
        $this->assertDatabaseCount('website_sections', 0);
    }

    public function test_banners_show_only_inside_their_window_and_expire(): void
    {
        $live = WebsiteBanner::factory()->create();
        WebsiteBanner::factory()->lapsed()->create();
        WebsiteBanner::factory()->create(['status' => LifecycleStatus::Draft]);
        $openEnded = WebsiteBanner::factory()->create(['starts_at' => null, 'ends_at' => null]);

        $this->assertEqualsCanonicalizing([$live->id, $openEnded->id], WebsiteBanner::query()->active()->pluck('id')->all());
        $this->assertSame(1, app(ExpireBanners::class)());
    }

    public function test_settings_use_a_string_key_and_social_links_are_unique_per_platform(): void
    {
        WebsiteSetting::create(['setting_key' => 'contact.email', 'value' => 'hello@example.test', 'is_public' => true]);
        $this->assertSame('hello@example.test', WebsiteSetting::query()->find('contact.email')->value);
        $this->assertDatabaseRejects(fn () => WebsiteSetting::create(['setting_key' => 'contact.email']), 'duplicate key');

        SocialLink::create(['platform' => SocialPlatform::Instagram, 'url' => 'https://example.test/ig']);
        $this->assertDatabaseRejects(fn () => SocialLink::create(['platform' => SocialPlatform::Instagram, 'url' => 'https://example.test/ig2']));
    }

    public function test_contact_messages_enforce_vocabulary_and_never_store_raw_ips(): void
    {
        $message = ContactMessage::factory()->create();

        $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{26}$/', $message->public_id);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $message->ip_hash);
        $this->assertFalse(Schema::hasColumn('contact_messages', 'ip_address'));
        $this->assertDatabaseRejects(fn () => DB::table('contact_messages')->where('id', $message->id)->update(['status' => 'deleted']), 'status');
    }

    public function test_notifications_belong_to_users_and_protect_them_from_deletion(): void
    {
        $user = User::factory()->customer()->create();
        $notification = Notification::create(['user_id' => $user->id, 'channel' => 'mail', 'type' => 'membership.activated', 'subject' => 'Welcome', 'body' => 'Hello']);

        $this->assertSame($user->id, $notification->user->id);
        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $user->id)->delete());
        $this->assertDatabaseRejects(fn () => DB::table('notifications')->where('id', $notification->id)->update(['channel' => 'carrier_pigeon']), 'channel');
    }

    public function test_audit_log_records_who_what_which_entity_and_cannot_be_changed(): void
    {
        $admin = User::factory()->admin()->create();
        $log = AuditLog::create([
            'actor_user_id' => $admin->id, 'action' => 'partner.updated', 'subject_type' => 'partner', 'subject_id' => 42,
            'old_values' => ['status' => 'draft'], 'new_values' => ['status' => 'active'], 'ip_hash' => hash('sha256', '203.0.113.9'),
        ]);

        $fresh = $log->fresh();
        $this->assertSame(['status' => 'draft'], $fresh->old_values);
        $this->assertSame($admin->id, $fresh->actor->id);
        $this->assertNotNull($fresh->created_at);
        $this->assertNull($fresh->updated_at ?? null);
        foreach (['password', 'email', 'token'] as $col) {
            $this->assertFalse(Schema::hasColumn('audit_logs', $col));
        }

        $this->assertThrows(fn () => $log->update(['action' => 'x']), LogicException::class);
        $this->assertThrows(fn () => $log->delete(), LogicException::class);
        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $admin->id)->delete(), 'actor of an audit entry');
    }

    public function test_authentication_events_can_describe_unknown_accounts_without_storing_the_identifier(): void
    {
        $user = User::factory()->customer()->create();
        AuthenticationEvent::create(['user_id' => $user->id, 'event' => AuthenticationEventType::LoginSucceeded, 'ip_hash' => hash('sha256', '203.0.113.9'), 'occurred_at' => now()]);
        $unknown = AuthenticationEvent::create([
            'user_id' => null, 'identifier_hash' => hash_hmac('sha256', 'nobody@example.test', 'secret'),
            'event' => AuthenticationEventType::LoginFailed, 'ip_hash' => hash('sha256', '203.0.113.9'), 'occurred_at' => now(),
        ]);

        $this->assertNull($unknown->user);
        $this->assertFalse(Schema::hasColumn('authentication_events', 'email'));
        $this->assertDatabaseRejects(fn () => DB::table('users')->where('id', $user->id)->delete(), 'user with security history');
        $this->assertThrows(fn () => $unknown->delete(), LogicException::class);
    }
}
