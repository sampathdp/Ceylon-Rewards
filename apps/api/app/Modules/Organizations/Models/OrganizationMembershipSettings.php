<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membership policy of one organization (formerly the programme). `next_number` is only changed by
 * OrganizationNumberAllocator under a row lock.
 *
 * @property list<array{key: string, label: string, type: string, required: bool}>|null $eligibility_fields
 * @property array{heading?: string, body?: string}|null $landing_content
 * @property list<array{title: string, text?: string|null}>|null $benefits
 * @property string $card_prefix Physical card numbers and batch codes start with it; set once, never edited
 * @property bool $registration_enabled
 * @property int $number_padding
 * @property int $next_number
 * @property int $validity_months
 * @property int $approval_sla_working_hours
 */
class OrganizationMembershipSettings extends Model
{
    protected $table = 'organization_membership_settings';

    /** @var list<string> */
    protected $fillable = [
        'registration_enabled', 'number_prefix', 'number_padding', 'validity_months',
        'approval_sla_working_hours', 'eligibility_fields', 'landing_content', 'benefits', 'terms',
    ];

    protected function casts(): array
    {
        return [
            'registration_enabled' => 'boolean', 'number_padding' => 'integer', 'next_number' => 'integer',
            'validity_months' => 'integer', 'approval_sla_working_hours' => 'integer',
            'eligibility_fields' => 'array', 'landing_content' => 'array', 'benefits' => 'array',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return list<string> */
    public function eligibilityKeys(): array
    {
        return array_column($this->eligibility_fields ?? [], 'key');
    }
}
