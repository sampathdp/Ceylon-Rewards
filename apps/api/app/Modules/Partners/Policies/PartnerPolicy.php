<?php

declare(strict_types=1);

namespace App\Modules\Partners\Policies;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;

/**
 * Admin rules for the partner network. Each method requires the matching ability;
 * `delete` additionally refuses a live (active) partner, so a business that is
 * still showing on the website cannot vanish with one click.
 */
class PartnerPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAbility(Ability::PartnersView);
    }

    public function view(User $actor, Partner $partner): bool
    {
        return $actor->hasAbility(Ability::PartnersView);
    }

    public function create(User $actor): bool
    {
        return $actor->hasAbility(Ability::PartnersCreate);
    }

    public function update(User $actor, Partner $partner): bool
    {
        return $actor->hasAbility(Ability::PartnersUpdate);
    }

    public function delete(User $actor, Partner $partner): bool
    {
        return $actor->hasAbility(Ability::PartnersDelete) && $partner->status !== PartnerStatus::Active;
    }
}
