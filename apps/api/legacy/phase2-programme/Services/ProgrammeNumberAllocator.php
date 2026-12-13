<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Services;

use App\Modules\Corporate\Models\MembershipProgramme;
use App\Shared\Http\Problems\ProblemException;

/** Must be called inside the membership creation transaction. */
final class ProgrammeNumberAllocator
{
    public function next(int $programmeId): string
    {
        $programme = MembershipProgramme::query()->whereKey($programmeId)->lockForUpdate()->firstOrFail();
        $sequence = $programme->next_number;
        $number = $programme->number_prefix.str_pad((string) $sequence, $programme->number_padding, '0', STR_PAD_LEFT);
        if (strlen($number) > 20) {
            throw ProblemException::conflict('membership_number_exhausted', 'This programme has exhausted its membership number format.');
        }
        $programme->forceFill(['next_number' => $sequence + 1])->save();

        return $number;
    }
}
