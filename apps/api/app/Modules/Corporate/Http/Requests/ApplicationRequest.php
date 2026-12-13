<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Requests;

use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;

class ApplicationRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && $this->user()->isCustomer();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['answers' => ['present', 'array', 'max:20']];
    }
}
