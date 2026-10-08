<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;

/**
 * Block, unblock, mark lost, replace or issue: takes only an optional reason. The policy
 * ability to check is named in the route defaults, next to the `can:` middleware.
 */
class CardActionRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $ability = $this->route()?->defaults['ability'] ?? null;
        $card = $this->route('card');

        if (! $user instanceof User || ! is_string($ability)) {
            return false;
        }

        // Acting on an existing card is checked against that card; issuing (under a membership) against the card class.
        return $user->can($ability, $card instanceof MembershipCard ? $card : MembershipCard::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['reason' => ['nullable', 'string', 'max:500'], 'replacement_card' => ['nullable', 'string', 'size:26']];
    }

    public function reason(): ?string
    {
        $reason = $this->validated('reason');

        return is_string($reason) ? $reason : null;
    }

    /** Public id of a manufactured UNASSIGNED card to use as the replacement (replace only). */
    public function replacementCard(): ?string
    {
        $id = $this->validated('replacement_card');

        return is_string($id) && $id !== '' ? $id : null;
    }
}
