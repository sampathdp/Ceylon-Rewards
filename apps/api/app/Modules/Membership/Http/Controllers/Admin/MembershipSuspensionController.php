<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Admin;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Actions\SuspendMembership;
use App\Modules\Membership\Http\Requests\MembershipReasonRequest;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;

final class MembershipSuspensionController
{
    public function store(MembershipReasonRequest $request, Membership $membership, SuspendMembership $suspend): MembershipAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();
        $reason = $request->validated('reason');

        return new MembershipAdminResource(
            $suspend->suspend($actor, $membership, is_string($reason) ? $reason : null)->load(MembershipController::WITH),
        );
    }

    public function destroy(MembershipReasonRequest $request, Membership $membership, SuspendMembership $suspend): MembershipAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();
        $reason = $request->validated('reason');

        return new MembershipAdminResource(
            $suspend->reinstate($actor, $membership, is_string($reason) ? $reason : null)->load(MembershipController::WITH),
        );
    }
}
