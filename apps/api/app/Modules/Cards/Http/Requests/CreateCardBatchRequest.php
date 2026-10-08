<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Actions\GenerateCardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;

class CreateCardBatchRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('batch', MembershipCard::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', 'max:'.GenerateCardBatch::MAX_QUANTITY],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
