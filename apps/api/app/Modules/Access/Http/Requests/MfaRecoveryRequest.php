<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;

class MfaRecoveryRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['code' => ['required', 'string', 'regex:/^[A-Fa-f0-9]{20}$/']];
    }
}
