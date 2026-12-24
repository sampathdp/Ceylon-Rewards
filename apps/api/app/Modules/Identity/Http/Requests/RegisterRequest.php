<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Support\IdentityDocument;
use App\Modules\Identity\Support\PhoneProof;
use App\Shared\Http\Requests\ApiFormRequest;
use App\Shared\Rules\PasswordPolicy;

/**
 * Registration input. Only these keys ever reach the action (`validated()`); a
 * request that also sends `type`, `status`, `email_verified_at` or `roles` has them
 * ignored, so an account can only ever be created as an unverified customer.
 */
class RegisterRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();
        $this->normalizePhone();
        foreach (['national_id', 'passport_number'] as $key) {
            if (is_string($this->input($key))) {
                $this->merge([$key => IdentityDocument::normalize($this->input($key))]);
            }
        }
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return UploadPhotoRequest::photoMessages();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'first_name' => self::nameRules(),
            'last_name' => self::nameRules(),
            // Uniqueness is deliberately NOT validated here: that would reveal registered emails.
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'nationality' => ['required', 'string', 'in:'.IdentityDocument::SRI_LANKAN.','.IdentityDocument::FOREIGN],
            'national_id' => ['required_if:nationality,'.IdentityDocument::SRI_LANKAN, 'prohibited_unless:nationality,'.IdentityDocument::SRI_LANKAN, 'nullable', 'string', 'max:12', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! IdentityDocument::validNic($value)) {
                    $fail('Enter a valid Sri Lankan NIC (9 digits and V/X, or 12 digits).');
                }
            }],
            'passport_number' => ['required_if:nationality,'.IdentityDocument::FOREIGN, 'prohibited_unless:nationality,'.IdentityDocument::FOREIGN, 'nullable', 'string', 'max:9', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! IdentityDocument::validPassport($value)) {
                    $fail('Enter a valid passport number (6-9 letters and digits).');
                }
            }],
            'phone' => self::requiredPhoneRules(),
            // Proof from POST /auth/phone/verify that this number received and entered its SMS code.
            'phone_verification_token' => ['required', 'string', 'max:300', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_string($value) || ! PhoneProof::valid($value, (string) $this->input('phone'))) {
                    $fail('Verify your mobile number first.');
                }
            }],
            // The live selfie taken during registration; becomes the member's profile photo.
            'photo' => UploadPhotoRequest::photoRules((bool) config('security.registration.require_photo')),
            'password' => PasswordPolicy::rules(),
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'after:1900-01-01', 'before:-13 years'],
            'address_line' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:60', 'exists:districts,slug'],
            'organization' => ['sometimes', 'string', 'max:80', 'exists:organizations,slug'],
            // Deprecated: legacy programme slugs still resolve through the migration map.
            'programme' => ['sometimes', 'string', 'max:80', 'exists:membership_programmes,slug'],
            // Secret from a single-use invite link; joins the invite's organization even when its registration is closed.
            'invite' => ['sometimes', 'string', 'max:100'],
            'marketing_opt_in' => ['sometimes', 'boolean'],
            'terms_accepted' => ['required', 'accepted'],
        ];
    }
}
