<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Partners\Models\Partner;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CountsQueries;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

/** The two high-volume, append-only collections: cursor pagination, exact filters, no leaks. */
class LogsApiTest extends TestCase
{
    use CountsQueries;
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    private function audit(string $action, ?int $actorId = null, ?string $at = null): AuditLog
    {
        $partner = Partner::factory()->create();

        $log = AuditLog::create([
            'actor_user_id' => $actorId,
            'action' => $action,
            'subject_type' => 'partner',
            'subject_id' => $partner->id,
            'subject_public_id' => $partner->public_id,
            'old_values' => ['x' => 1],
            'new_values' => ['x' => 2],
            'ip_hash' => str_repeat('a', 64),
        ]);
        if ($at !== null) {
            AuditLog::query()->whereKey($log->id)->update(['created_at' => $at]);
        }

        return $log;
    }

    // --- audit logs --------------------------------------------------------------------

    public function test_audit_logs_require_their_ability(): void
    {
        $this->getJson('/api/v1/admin/audit-logs')->assertUnauthorized();

        $this->actingAsAdmin($this->admin('content_manager'))->getJson('/api/v1/admin/audit-logs')->assertForbidden();
        $this->actingAsAdmin($this->admin('admin'))->getJson('/api/v1/admin/audit-logs')->assertOk();
    }

    public function test_audit_logs_use_cursor_pagination_newest_first(): void
    {
        foreach (range(1, 5) as $i) {
            $this->audit("partner.updated_{$i}");
        }
        $this->actingAsAdmin($this->admin('admin'));

        $first = $this->getJson('/api/v1/admin/audit-logs?per_page=2')->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(['partner.updated_5', 'partner.updated_4'], array_column($first->json('data'), 'action'));
        $this->assertNotNull($first->json('meta.next_cursor'));
        $this->assertArrayNotHasKey('total', $first->json('meta'), 'cursor pages carry no (expensive) total');

        $second = $this->getJson('/api/v1/admin/audit-logs?per_page=2&cursor='.$first->json('meta.next_cursor'))->assertOk();
        $this->assertSame(['partner.updated_3', 'partner.updated_2'], array_column($second->json('data'), 'action'));

        $last = $this->getJson('/api/v1/admin/audit-logs?per_page=2&cursor='.$second->json('meta.next_cursor'))->assertOk();
        $this->assertSame(['partner.updated_1'], array_column($last->json('data'), 'action'));
        $this->assertNull($last->json('meta.next_cursor'));

        $this->getJson('/api/v1/admin/audit-logs?per_page=101')->assertUnprocessable();
        $this->getJson('/api/v1/admin/audit-logs?cursor=not-a-real-cursor')->assertUnprocessable()->assertJsonValidationErrors(['cursor']);
    }

    public function test_audit_log_filters(): void
    {
        $admin = $this->admin('admin');
        $this->audit('partner.created', $admin->id, '2026-01-10 10:00:00');
        $this->audit('partner.updated', $admin->id, '2026-02-10 10:00:00');
        $this->audit('offer.created', null, '2026-03-10 10:00:00');
        $this->actingAsAdmin($admin);

        $actions = static fn ($r): array => array_column($r->json('data'), 'action');

        $this->assertSame(['partner.updated'], $actions($this->getJson('/api/v1/admin/audit-logs?action=partner.updated')));
        $this->assertSame(['partner.updated', 'partner.created'], $actions($this->getJson('/api/v1/admin/audit-logs?actor='.$admin->public_id)));
        $this->assertSame(['partner.updated'], $actions($this->getJson('/api/v1/admin/audit-logs?from=2026-02-01&to=2026-02-28')));
        $this->assertCount(3, $this->getJson('/api/v1/admin/audit-logs?subject_type=partner')->json('data'));
        $this->assertSame([], $actions($this->getJson('/api/v1/admin/audit-logs?actor=01ARZ3NDEKTSV4RRFFQ69G5FAV')));

        foreach (['action=x%27%20OR%201=1', 'subject_type=a.b', 'actor=short', 'from=never', 'from=2026-03-01&to=2026-01-01'] as $bad) {
            $this->getJson('/api/v1/admin/audit-logs?'.$bad)->assertUnprocessable();
        }
    }

    public function test_audit_log_responses_hide_internal_columns(): void
    {
        $this->audit('partner.updated');
        $this->actingAsAdmin($this->admin('admin'));

        $body = (string) $this->getJson('/api/v1/admin/audit-logs')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('/"(id|actor_user_id|subject_id)":\s*\d+/', $body);
        $this->assertStringNotContainsString('ip_hash', $body);
    }

    public function test_audit_listing_does_not_run_per_row_queries(): void
    {
        $admin = $this->admin('admin');
        $this->actingAsAdmin($admin);
        $this->getJson('/api/v1/admin/audit-logs')->assertOk(); // warm-up

        foreach (range(1, 3) as $_) {
            $this->audit('partner.updated', $admin->id);
        }
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/audit-logs')->assertOk());
        foreach (range(1, 20) as $_) {
            $this->audit('partner.updated', $admin->id);
        }
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/audit-logs')->assertOk());

        $this->assertSame($small, $large);
    }

    // --- verification logs ---------------------------------------------------------------

    public function test_verification_logs_require_their_ability(): void
    {
        $this->getJson('/api/v1/admin/verification-logs')->assertUnauthorized();

        $this->actingAsAdmin($this->admin('content_manager'))->getJson('/api/v1/admin/verification-logs')->assertForbidden();
        $this->actingAsAdmin($this->admin('admin'))->getJson('/api/v1/admin/verification-logs')->assertOk()->assertJsonPath('success', true);
    }

    public function test_verification_logs_show_outcome_without_identifying_secrets(): void
    {
        $partner = Partner::factory()->create(['business_name' => 'Demo Cafe']);
        $card = MembershipCard::factory()->create();
        VerificationLog::factory()->create(['membership_card_id' => $card->id, 'partner_id' => $partner->id, 'ip_hash' => str_repeat('b', 64)]);
        VerificationLog::factory()->notFound()->create();
        $this->actingAsAdmin($this->admin('admin'));

        $response = $this->getJson('/api/v1/admin/verification-logs')->assertOk()->assertJsonCount(2, 'data');
        $rows = collect($response->json('data'));

        $known = $rows->firstWhere('result', 'valid');
        $this->assertSame($card->public_id, $known['card']['id']);
        $this->assertSame(substr($card->card_number, -4), $known['card']['last4']);
        $this->assertSame('Demo Cafe', $known['partner']['name']);

        $unknown = $rows->firstWhere('result', 'not_found');
        $this->assertNull($unknown['card'], 'a scan of an unknown token identifies nothing');
        $this->assertNull($unknown['partner']);

        $body = (string) $response->getContent();
        $this->assertStringNotContainsString('ip_hash', $body);
        $this->assertStringNotContainsString(str_repeat('b', 64), $body);
        $this->assertStringNotContainsString('credential', $body);
        $this->assertStringNotContainsString($card->card_number, $body, 'only the last four digits are shown');
        $this->assertDoesNotMatchRegularExpression('/"(id|membership_card_id|partner_id)":\s*\d+/', $body);
    }

    public function test_verification_logs_have_unique_opaque_ids_when_scans_share_visible_fields(): void
    {
        VerificationLog::factory()->notFound()->count(2)->create(['verified_at' => '2026-10-04 16:21:35']);
        $this->actingAsAdmin($this->admin('admin'));

        $rows = $this->getJson('/api/v1/admin/verification-logs')->assertOk()->json('data');
        $this->assertCount(2, $rows);
        $this->assertNotSame($rows[0]['id'], $rows[1]['id']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $rows[0]['id']);
        $this->assertSame($rows[0]['verified_at'], $rows[1]['verified_at']);
        $this->assertNull($rows[0]['card']);
        $this->assertNull($rows[1]['card']);
    }

    public function test_verification_log_filters_and_cursor_pagination(): void
    {
        $partnerA = Partner::factory()->create();
        $partnerB = Partner::factory()->create();
        VerificationLog::factory()->create(['partner_id' => $partnerA->id, 'verified_at' => '2026-01-05 09:00:00']);
        VerificationLog::factory()->create(['partner_id' => $partnerA->id, 'result' => VerificationResult::Expired, 'verified_at' => '2026-02-05 09:00:00']);
        VerificationLog::factory()->create(['partner_id' => $partnerB->id, 'channel' => VerificationChannel::Nfc, 'verified_at' => '2026-03-05 09:00:00']);
        $this->actingAsAdmin($this->admin('admin'));

        $results = static fn ($r): array => array_column($r->json('data'), 'result');

        $this->assertSame(['valid', 'expired', 'valid'], $results($this->getJson('/api/v1/admin/verification-logs')), 'newest first');
        $this->assertSame(['expired'], $results($this->getJson('/api/v1/admin/verification-logs?result=expired')));
        $this->assertCount(1, $this->getJson('/api/v1/admin/verification-logs?channel=nfc')->json('data'));
        $this->assertCount(2, $this->getJson('/api/v1/admin/verification-logs?partner='.$partnerA->public_id)->json('data'));
        $this->assertCount(1, $this->getJson('/api/v1/admin/verification-logs?from=2026-02-01&to=2026-02-28')->json('data'));
        $this->assertCount(0, $this->getJson('/api/v1/admin/verification-logs?partner=01ARZ3NDEKTSV4RRFFQ69G5FAV')->json('data'));

        $page1 = $this->getJson('/api/v1/admin/verification-logs?per_page=2')->assertJsonCount(2, 'data');
        $page2 = $this->getJson('/api/v1/admin/verification-logs?per_page=2&cursor='.$page1->json('meta.next_cursor'))->assertJsonCount(1, 'data');
        $this->assertNull($page2->json('meta.next_cursor'));

        foreach (['result=hacked', 'channel=carrier-pigeon', 'partner=1', 'to=2026-01-01&from=2026-02-01', 'per_page=0'] as $bad) {
            $this->getJson('/api/v1/admin/verification-logs?'.$bad)->assertUnprocessable();
        }
    }

    public function test_history_stays_readable_after_a_partner_is_deleted(): void
    {
        $partner = Partner::factory()->create(['business_name' => 'Closed Down']);
        VerificationLog::factory()->create(['partner_id' => $partner->id]);
        $partner->delete();
        $this->actingAsAdmin($this->admin('admin'));

        $this->getJson('/api/v1/admin/verification-logs')->assertOk()->assertJsonPath('data.0.partner.name', 'Closed Down');
    }

    public function test_verification_listing_does_not_run_per_row_queries(): void
    {
        $this->actingAsAdmin($this->admin('admin'));
        $this->getJson('/api/v1/admin/verification-logs')->assertOk(); // warm-up

        VerificationLog::factory()->count(3)->create();
        $small = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/verification-logs')->assertOk());
        VerificationLog::factory()->count(20)->create();
        $large = $this->queriesDuring(fn () => $this->getJson('/api/v1/admin/verification-logs')->assertOk());

        $this->assertSame($small, $large);
    }
}
