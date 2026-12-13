<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Requests;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationBranding;
use App\Modules\Organizations\Support\Slugs;
use App\Shared\Http\Requests\ApiFormRequest;
use Illuminate\Validation\Rule;

/**
 * Create (POST) or update (PUT) an organization. Authorization is the route's `can:` ability plus the
 * controller's scope and field-level checks (slug and status need stronger abilities).
 */
class OrganizationRequest extends ApiFormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Organization|null $organization */
        $organization = $this->route('organization');
        $creating = $organization === null;
        $hex = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        $font = ['nullable', Rule::in(config('organizations.fonts'))];

        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'min:2', 'max:150'],
            'legal_name' => ['sometimes', 'nullable', 'string', 'max:200'],
            'slug' => ['sometimes', 'nullable', 'string', 'min:3', 'max:60', 'regex:'.Slugs::PATTERN,
                Rule::notIn(Slugs::reserved()), Rule::unique('organizations', 'slug')->ignore($organization?->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'email' => ['sometimes', 'nullable', 'email:rfc', 'max:190'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[0-9+()\s-]+$/'],
            'website_url' => ['sometimes', 'nullable', 'url:https,http', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:500'],
            'status' => ['sometimes', Rule::in(Organization::STATUSES)],

            'website' => [$creating ? 'sometimes' : 'prohibited', 'array'],
            'website.enabled' => ['sometimes', 'boolean'],
            'website.display_name' => ['sometimes', 'nullable', 'string', 'max:150'],
            'website.tagline' => ['sometimes', 'nullable', 'string', 'max:200'],
            'website.default_language' => ['sometimes', Rule::in(['en', 'si', 'ta'])],
            'website.contact_email' => ['sometimes', 'nullable', 'email:rfc', 'max:190'],
            'website.contact_phone' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/^[0-9+()\s-]+$/'],
            'website.contact_address' => ['sometimes', 'nullable', 'string', 'max:500'],

            'branding' => [$creating ? 'sometimes' : 'prohibited', 'array'],
            ...collect(OrganizationBranding::COLORS)->mapWithKeys(static fn (string $c): array => ["branding.color_{$c}" => $hex])->all(),
            'branding.heading_font' => $font,
            'branding.body_font' => $font,
        ];
    }

    public function messages(): array
    {
        return ['slug.not_in' => 'This address is reserved by the main website. Choose another.'];
    }
}
