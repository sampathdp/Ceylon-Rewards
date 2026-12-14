<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Http\Requests\ApiFormRequest;
use App\Shared\Rules\PasswordPolicy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\Rule;

/**
 * A customer created by staff (`customers.create`): the same details as self-registration, except the
 * SMS check of the mobile number. Staff are trusted and signed in, so a taken email or number is
 * reported plainly here (registration hides it so it cannot be used to probe who has an account).
 * Only these keys reach the action: type, status and verification are set there, never read from input.
 */
class CreateCustomerRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasAbility(Ability::CustomersCreate);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();
        $this->normalizePhone();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return UploadPhotoRequest::photoMessages() + [
            'email.unique' => 'A customer with this email already exists.',
            'phone.unique' => 'A customer with this mobile number already exists.',
            'terms_accepted.accepted' => 'Confirm that the customer accepted the terms.',
        ];
    }

    /**
     * The organization the new account joins. Another organization than the platform must be one the
     * admin works with (assigned, or `organizations.manage`); anything else is a 404.
     */
    public function organization(): Organization
    {
        $id = $this->validated('organization');
        if (! is_string($id)) {
            return Organization::platform();
        }
        /** @var User $actor */
        $actor = $this->user();
        $organization = Organization::query()->where('public_id', $id)->firstOrFail();
        if (! $organization->is_platform && ! Organization::query()->accessibleTo($actor)->whereKey($organization->id)->exists()) {
            throw (new ModelNotFoundException)->setModel(Organization::class);
        }

        return $organization;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'first_name' => self::nameRules(),
            'last_name' => self::nameRules(),
            'email' => ['required', 'string', 'email:rfc', 'max:254', Rule::unique('users', 'email')],
            'phone' => [...self::requiredPhoneRules(), Rule::unique('users', 'phone')],
            // The customer sets their own password with "forgot password"; this one is temporary.
            'password' => PasswordPolicy::rules(confirmed: false),
            'district' => ['nullable', 'string', 'max:60', 'exists:districts,slug'],
            // Public id of the organization the account belongs to; omitted = the platform organization.
            'organization' => ['nullable', 'string', 'size:26'],
            'marketing_opt_in' => ['sometimes', 'boolean'],
            'terms_accepted' => ['required', 'accepted'],
            'photo' => UploadPhotoRequest::photoRules(false),
        ];
    }
}
