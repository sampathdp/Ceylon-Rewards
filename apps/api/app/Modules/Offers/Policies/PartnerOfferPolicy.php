<?php

declare(strict_types=1);

namespace App\Modules\Offers\Policies;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Enums\LifecycleStatus;

/** Admin rules for partner offers. Only a draft can be deleted: anything that ever ran stays as history. */
class PartnerOfferPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAbility(Ability::OffersView);
    }

    public function view(User $actor, PartnerOffer $offer): bool
    {
        return $actor->hasAbility(Ability::OffersView);
    }

    public function create(User $actor): bool
    {
        return $actor->hasAbility(Ability::OffersCreate);
    }

    public function update(User $actor, PartnerOffer $offer): bool
    {
        return $actor->hasAbility(Ability::OffersUpdate);
    }

    public function delete(User $actor, PartnerOffer $offer): bool
    {
        return $actor->hasAbility(Ability::OffersDelete) && $offer->status === LifecycleStatus::Draft;
    }
}
