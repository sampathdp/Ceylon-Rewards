<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Partners\Models\Partner;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VerificationLog> */
class VerificationLogFactory extends Factory
{
    protected $model = VerificationLog::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'membership_card_id' => MembershipCard::factory(),
            'partner_id' => Partner::factory(),
            'partner_location_id' => null,
            'channel' => VerificationChannel::Qr,
            'result' => VerificationResult::Valid,
            'ip_hash' => hash('sha256', fake()->ipv4()),
            'verified_at' => now(),
        ];
    }

    /** A scan whose token matched no card: nothing identifying is stored. */
    public function notFound(): static
    {
        return $this->state(['membership_card_id' => null, 'partner_id' => null, 'result' => VerificationResult::NotFound]);
    }
}
