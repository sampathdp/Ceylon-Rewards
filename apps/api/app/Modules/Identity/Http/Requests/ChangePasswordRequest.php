<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Shared\Http\Middleware\SurfaceSession;
use App\Shared\Http\Requests\ApiFormRequest;
use App\Shared\Rules\PasswordPolicy;

/** Changing a password requires the current one (a stolen session alone is not enough). */
class ChangePasswordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $guard = SurfaceSession::for($this);

        return [
            'current_password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH, 'current_password:'.$guard],
            'password' => [...PasswordPolicy::rules(), 'different:current_password'],
        ];
    }
}
