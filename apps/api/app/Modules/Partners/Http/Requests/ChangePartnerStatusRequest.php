<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ChangePartnerStatusRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $partner = $this->route('partner');

        return $user instanceof User && $partner instanceof Partner && $user->can('update', $partner);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(PartnerStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
