<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\ActivateMembership;
use App\Modules\Membership\Http\Requests\ActivateMembershipRequest;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;

final class MembershipActivationController
{
    public function store(ActivateMembershipRequest $request, Membership $membership, ActivateMembership $activate): MembershipAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();

        return new MembershipAdminResource($activate($actor, $membership)->load(MembershipController::WITH));
    }
}
