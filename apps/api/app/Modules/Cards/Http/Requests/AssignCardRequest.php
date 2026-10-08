<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;

class AssignCardRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $card = $this->route('card');

        return $user instanceof User && $card instanceof MembershipCard && $user->can('assign', $card);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'membership' => ['required', 'string', 'size:26', 'exists:memberships,public_id'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
