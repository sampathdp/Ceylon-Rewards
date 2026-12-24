<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ReviewApplicationRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof User && $actor->hasAbility(Ability::ApplicationsReview)
            && (! $this->filled('card_id') || $actor->hasAbility(Ability::CardsAssign)); // picking a card by hand
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['pending_review', 'additional_information_required', 'approved', 'rejected'])],
            'note' => ['required_if:decision,additional_information_required,rejected', 'nullable', 'string', 'max:1000'],
            'plan_id' => ['required_if:decision,approved', 'nullable', 'string', 'size:26', Rule::exists('membership_plans', 'public_id')->where('is_active', true)],
            'card_id' => ['nullable', 'string', 'size:26', Rule::exists('membership_cards', 'public_id')],
        ];
    }
}
