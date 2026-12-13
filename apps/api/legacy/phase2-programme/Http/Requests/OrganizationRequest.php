<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class OrganizationRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof User && $actor->hasAbility(Ability::ProgrammesManage);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('organization')?->id;

        return [
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('corporate_organizations', 'slug')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'suspended', 'inactive'])],
        ];
    }
}
