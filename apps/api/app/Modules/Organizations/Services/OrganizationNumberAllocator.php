<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Organizations\Models\OrganizationMembershipSettings;
use App\Shared\Http\Problems\ProblemException;

/** Printable membership numbers per organization. Must be called inside the membership creation transaction. */
final class OrganizationNumberAllocator
{
    public function next(int $organizationId): string
    {
        $settings = OrganizationMembershipSettings::query()->where('organization_id', $organizationId)->lockForUpdate()->firstOrFail();
        $sequence = $settings->next_number;
        $number = $settings->number_prefix.str_pad((string) $sequence, $settings->number_padding, '0', STR_PAD_LEFT);
        if (strlen($number) > 20) {
            throw ProblemException::conflict('membership_number_exhausted', 'This organization has exhausted its membership number format.');
        }
        $settings->forceFill(['next_number' => $sequence + 1])->save();

        return $number;
    }
}
