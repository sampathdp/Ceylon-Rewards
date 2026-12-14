<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

/** Mobile-app sign-in with an SMS code: the OTP shape plus a device label. */
class TokenOtpLoginRequest extends VerifyOtpRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['remember']);

        return $rules + ['device_name' => ['required', 'string', 'max:100']];
    }
}
