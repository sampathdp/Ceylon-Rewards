<?php

declare(strict_types=1);

namespace App\Modules\Access\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;
use App\Shared\Rules\PasswordPolicy;

class ResetAdminPasswordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->hasAbility(Ability::UsersManage);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['password' => PasswordPolicy::rules()];
    }
}
