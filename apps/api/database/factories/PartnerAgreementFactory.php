<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Agreements\Models\PartnerAgreement;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerAgreement> */
class PartnerAgreementFactory extends Factory
{
    protected $model = PartnerAgreement::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'reference' => 'DEMO-AGR-'.fake()->unique()->numberBetween(1, 999999),
            'status' => AgreementStatus::Draft,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function active(): static
    {
        return $this->state([
            'status' => AgreementStatus::Active,
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addYear(),
            'signed_at' => now()->subMonth(),
            'signed_by_name' => 'Demo Signatory',
        ]);
    }

    /** Active on paper but past its end date. */
    public function lapsed(): static
    {
        return $this->state([
            'status' => AgreementStatus::Active,
            'starts_at' => now()->subYear(),
            'ends_at' => now()->subHour(),
            'signed_at' => now()->subYear(),
        ]);
    }
}
