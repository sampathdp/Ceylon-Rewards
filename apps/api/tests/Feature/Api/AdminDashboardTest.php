<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithSecurity;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use InteractsWithSecurity;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAccess();
    }

    public function test_dashboard_requires_its_ability(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
    }

    public function test_dashboard_returns_counts_only(): void
    {
        $card = MembershipCard::factory()->create();
        VerificationLog::factory()->create([
            'membership_card_id' => $card->id,
            'result' => VerificationResult::Valid,
            'verified_at' => now()->subHour(),
        ]);
        VerificationLog::factory()->create([
            'membership_card_id' => $card->id,
            'result' => VerificationResult::NotFound,
            'verified_at' => now()->subDays(3),
        ]);

        $response = $this->actingAsAdmin($this->admin('admin'))->getJson('/api/v1/admin/dashboard')->assertOk();

        $response->assertJsonPath('data.verifications.last_24h', 1)
            ->assertJsonPath('data.verifications.last_7d', 2)
            ->assertJsonPath('data.verifications.valid_last_7d', 1)
            ->assertJsonPath('data.cards.total', 1)
            ->assertJsonStructure(['data' => ['customers', 'memberships' => ['expiring_soon'], 'cards' => ['by_status'], 'partners', 'offers']]);
    }
}
