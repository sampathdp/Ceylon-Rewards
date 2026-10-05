<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Discounts\Enums\DiscountType;
use App\Modules\Discounts\Models\PartnerDiscount;
use App\Modules\Partners\Models\Partner;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PartnerDiscount> */
class PartnerDiscountFactory extends Factory
{
    protected $model = PartnerDiscount::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'partner_id' => Partner::factory(),
            'title' => 'Demo member discount',
            'description' => 'Fictional demonstration discount.',
            'type' => DiscountType::Percentage,
            'percent_value' => fake()->randomElement([5, 10, 15, 20]),
            'fixed_amount_minor' => null,
            'currency' => null,
            'benefit_description' => null,
            'status' => LifecycleStatus::Active,
            'starts_at' => now()->subDay(),
            'ends_at' => null,
        ];
    }

    public function fixedAmount(int $minor = 50_000): static
    {
        return $this->state([
            'type' => DiscountType::FixedAmount,
            'percent_value' => null,
            'fixed_amount_minor' => $minor,
            'currency' => 'LKR',
        ]);
    }

    public function customBenefit(string $text = 'Complimentary welcome drink'): static
    {
        return $this->state([
            'type' => DiscountType::CustomBenefit,
            'percent_value' => null,
            'benefit_description' => $text,
        ]);
    }
}
