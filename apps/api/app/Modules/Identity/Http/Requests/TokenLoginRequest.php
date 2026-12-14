<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

/** Mobile-app sign-in with email and password: the login shape plus a device label. */
class TokenLoginRequest extends LoginRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['remember']); // a token has its own lifetime

        return $rules + ['device_name' => ['required', 'string', 'max:100']];
    }
}
