<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers\Admin;

use App\Modules\Cards\Actions\ChangeCardStatus;
use App\Modules\Cards\Http\Requests\CardActionRequest;
use App\Modules\Cards\Http\Resources\CardAdminResource;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;

final class CardStatusController
{
    private const WITH = ['membership:id,public_id,membership_number', 'replacedBy:id,public_id'];

    public function block(CardActionRequest $request, MembershipCard $card, ChangeCardStatus $change): CardAdminResource
    {
        return $this->respond($change->block($this->actor($request), $card, $request->reason()));
    }

    public function unblock(CardActionRequest $request, MembershipCard $card, ChangeCardStatus $change): CardAdminResource
    {
        return $this->respond($change->unblock($this->actor($request), $card, $request->reason()));
    }

    public function lost(CardActionRequest $request, MembershipCard $card, ChangeCardStatus $change): CardAdminResource
    {
        return $this->respond($change->markLost($this->actor($request), $card, $request->reason()));
    }

    private function actor(CardActionRequest $request): User
    {
        /** @var User $actor */
        $actor = $request->user();

        return $actor;
    }

    private function respond(MembershipCard $card): CardAdminResource
    {
        return new CardAdminResource($card->load(self::WITH));
    }
}
