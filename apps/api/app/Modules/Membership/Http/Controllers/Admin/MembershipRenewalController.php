<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\RenewMembership;
use App\Modules\Membership\Http\Requests\RenewMembershipRequest;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;

final class MembershipRenewalController
{
    public function store(RenewMembershipRequest $request, Membership $membership, RenewMembership $renew): MembershipAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();
        $plan = $request->validated('plan_id');

        return new MembershipAdminResource(
            $renew($actor, $membership, is_string($plan) ? $plan : null)->load(MembershipController::WITH),
        );
    }
}
