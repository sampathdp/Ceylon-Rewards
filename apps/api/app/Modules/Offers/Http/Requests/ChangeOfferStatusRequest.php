<?php

declare(strict_types=1);

namespace App\Modules\Offers\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ChangeOfferStatusRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $offer = $this->route('offer');

        return $user instanceof User && $offer instanceof PartnerOffer && $user->can('update', $offer);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(LifecycleStatus::class)],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
