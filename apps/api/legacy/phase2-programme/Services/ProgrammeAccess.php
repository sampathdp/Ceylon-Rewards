<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Services;

use App\Modules\Access\Enums\Ability;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\DB;

final class ProgrammeAccess
{
    public function allows(User $actor, MembershipProgramme $programme, Ability $ability): bool
    {
        if (! $actor->hasAbility($ability)) {
            return false;
        }
        if ($actor->hasAbility(Ability::ProgrammesManage)) {
            return true;
        }

        return DB::table('programme_user_assignments')->where('membership_programme_id', $programme->id)
            ->where('admin_user_id', $actor->id)->exists();
    }

    public function require(User $actor, MembershipProgramme $programme, Ability $ability): void
    {
        abort_unless($this->allows($actor, $programme, $ability), 404);
    }
}
