<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Communication\Enums\ContactMessageKind;
use App\Modules\Communication\Models\ContactMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ContactMessage> */
class ContactMessageFactory extends Factory
{
    protected $model = ContactMessage::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'kind' => ContactMessageKind::General,
            'name' => fake()->name(),
            'email' => fake()->unique()->userName().'@example.test',
            'subject' => fake()->sentence(4),
            'message' => fake()->paragraph(),
            'ip_hash' => hash('sha256', fake()->ipv4()),
        ];
    }
}
