<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Requests;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;

class ExportCardBatchRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->can('export', MembershipCard::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['ticket' => ['required', 'string', 'size:48']];
    }
}
