<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ProgrammeAssignmentsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof User && $actor->hasAbility(Ability::ProgrammesManage);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'partner_ids' => ['present', 'array', 'max:500'],
            'partner_ids.*' => ['string', 'distinct', 'size:26', 'exists:partners,public_id'],
            'offer_ids' => ['present', 'array', 'max:500'],
            'offer_ids.*' => ['string', 'distinct', 'size:26', 'exists:partner_offers,public_id'],
            'admins' => ['present', 'array', 'max:100'],
            'admins.*.user_id' => ['required', 'string', 'distinct', 'size:26', Rule::exists('users', 'public_id')->where('type', 'admin')],
            'admins.*.role' => ['required', Rule::in(['corporate_admin', 'hr'])],
        ];
    }
}
