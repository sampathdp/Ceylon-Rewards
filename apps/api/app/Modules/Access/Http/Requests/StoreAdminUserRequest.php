<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;
use App\Shared\Rules\PasswordPolicy;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasAbility(Ability::UsersManage);
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeEmail();
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:254', 'unique:users,email'],
            'password' => PasswordPolicy::rules(confirmed: false),
            'display_name' => ['required', 'string', 'min:1', 'max:150'],
            'job_title' => ['nullable', 'string', 'max:100'],
            'roles' => ['required', 'array', 'min:1', 'max:5'],
            'roles.*' => ['required', 'string', 'distinct', Rule::exists('roles', 'name')],
        ];
    }
}
