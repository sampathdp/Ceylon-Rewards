<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use App\Shared\Http\Requests\ApiFormRequest;

class ResetAdminMfaRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['current_password' => ['required', 'string', 'max:128']];
    }
}
