<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Cards\Actions\AssignNextStockCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\ActivateMembership;
use App\Modules\Membership\Http\Requests\ActivateMembershipRequest;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;

final class MembershipActivationController
{
    public function store(ActivateMembershipRequest $request, Membership $membership, ActivateMembership $activate, AssignNextStockCard $assignCard): MembershipAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();

        $activated = $activate($actor, $membership);
        $card = $assignCard($actor, $activated, 'Assigned from stock when the membership was activated');

        return (new MembershipAdminResource($activated->refresh()->load([...MembershipController::WITH, 'cards:id,membership_id,card_number,kind,status'])))
            ->additional(['card_assignment' => MembershipController::cardAssignment($card)]);
    }
}
