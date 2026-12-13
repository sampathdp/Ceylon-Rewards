<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Services;

use App\Modules\Organizations\Models\OrganizationMembershipSettings;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ApplicationAnswers
{
    /** @param array<string, mixed> $answers
     * @return array<string, mixed>
     */
    public function validate(OrganizationMembershipSettings $settings, array $answers): array
    {
        $fields = $settings->eligibility_fields ?? [];
        $rules = [];
        $allowed = [];
        foreach ($fields as $field) {
            $key = $field['key'];
            $allowed[] = $key;
            if ($field['type'] === 'document') {
                continue;
            }
            $rules[$key] = [$field['required'] ? 'required' : 'nullable',
                $field['type'] === 'date' ? 'date' : ($field['type'] === 'number' ? 'numeric' : 'string'),
                ...($field['type'] === 'text' ? ['max:500'] : []),
                ...($key === 'employee_number' ? ['regex:/^[A-Za-z0-9_-]{1,80}$/'] : []),
                ...($key === 'vehicle_registration' ? ['regex:/^[A-Za-z0-9 -]{1,30}$/'] : []),
            ];
        }
        $unknown = array_diff(array_keys($answers), $allowed);
        if ($unknown !== []) {
            throw ValidationException::withMessages(['answers' => 'The application includes fields that are not configured for this organization.']);
        }

        return Validator::make($answers, $rules)->validate();
    }
}
