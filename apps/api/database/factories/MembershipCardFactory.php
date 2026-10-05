<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Membership\Models\Membership;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<MembershipCard> */
class MembershipCardFactory extends Factory
{
    protected $model = MembershipCard::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $credential = CardCredentials::generate();

        return [
            'membership_id' => Membership::factory(),
            'card_number' => CardCredentials::generateCardNumber(),
            'credential_hash' => $credential['hash'],
            'credential_hint' => $credential['hint'],
            'kind' => CardKind::Digital,
            'status' => CardStatus::Pending,
            'issued_at' => now()->subHour(),
        ];
    }

    public function physical(): static
    {
        return $this->state(['kind' => CardKind::Physical]);
    }

    public function active(): static
    {
        return $this->state(['status' => CardStatus::Active, 'activated_at' => now()]);
    }

    public function blocked(): static
    {
        return $this->state(['status' => CardStatus::Blocked, 'activated_at' => now()->subDay()]);
    }

    public function lost(): static
    {
        return $this->state(['status' => CardStatus::Lost, 'activated_at' => now()->subDay()]);
    }
}
