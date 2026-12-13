<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Requests;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

class ProgrammeRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor instanceof User && $actor->hasAbility(Ability::ProgrammesManage);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $id = $this->route('programme')?->id;

        return [
            'organization_id' => ['nullable', 'string', 'size:26', 'exists:corporate_organizations,public_id'],
            'slug' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('membership_programmes', 'slug')->ignore($id)],
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9]+$/', Rule::unique('membership_programmes', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['active', 'suspended', 'inactive'])],
            'registration_enabled' => ['required', 'boolean'],
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'landing_content' => ['nullable', 'array'],
            'landing_content.heading' => ['sometimes', 'string', 'max:150'],
            'landing_content.body' => ['sometimes', 'string', 'max:2000'],
            'eligibility_fields' => ['nullable', 'array', 'max:20'],
            'eligibility_fields.*.key' => ['required', 'string', 'distinct', 'regex:/^[a-z][a-z0-9_]{0,39}$/'],
            'eligibility_fields.*.label' => ['required', 'string', 'max:80'],
            'eligibility_fields.*.type' => ['required', Rule::in(['text', 'date', 'number', 'document'])],
            'eligibility_fields.*.required' => ['required', 'boolean'],
            'number_prefix' => ['required', 'string', 'max:12', 'regex:~^[A-Z0-9/-]+$~', Rule::unique('membership_programmes', 'number_prefix')->ignore($id)],
            'number_padding' => ['required', 'integer', 'between:3,8'],
            'validity_months' => ['required', 'integer', 'between:1,120'],
            'approval_sla_working_hours' => ['required', 'integer', 'between:1,720'],
        ];
    }
}
