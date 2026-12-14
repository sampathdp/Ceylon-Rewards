<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers\Admin;

use App\Modules\Cards\Actions\AssignCard;
use App\Modules\Cards\Actions\UnassignCard;
use App\Modules\Cards\Http\Requests\AssignCardRequest;
use App\Modules\Cards\Http\Requests\CardActionRequest;
use App\Modules\Cards\Http\Resources\CardAdminResource;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;

final class CardAssignmentController
{
    private const WITH = ['membership:id,public_id,membership_number,customer_id', 'membership.customer:user_id,first_name,last_name', 'batch:id,public_id,batch_code,organization_id', 'batch.organization:id,public_id,name'];

    public function assign(AssignCardRequest $request, MembershipCard $card, AssignCard $assign): CardAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();
        $membership = Membership::query()->where('public_id', $request->validated('membership'))->firstOrFail();
        $reason = $request->validated('reason');

        return new CardAdminResource($assign($actor, $card, $membership, is_string($reason) ? $reason : null)->load(self::WITH));
    }

    public function unassign(CardActionRequest $request, MembershipCard $card, UnassignCard $unassign): CardAdminResource
    {
        /** @var User $actor */
        $actor = $request->user();

        return new CardAdminResource($unassign($actor, $card, $request->reason())->load(self::WITH));
    }
}
