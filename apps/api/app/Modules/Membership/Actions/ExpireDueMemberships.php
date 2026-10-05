<?php

declare(strict_types=1);

namespace App\Modules\Membership\Actions;

use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Events\MembershipExpired;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipStatusHistory;
use Illuminate\Support\Facades\DB;

/**
 * Moves active or suspended memberships whose term has ended to `expired` and records why.
 * Idempotent: a row is re-checked under lock, so overlapping runs cannot
 * double-write history.
 */
final class ExpireDueMemberships
{
    public function __invoke(): int
    {
        $expired = 0;

        Membership::query()->dueForExpiry()->select('id')->chunkById(200, function ($memberships) use (&$expired): void {
            foreach ($memberships as $row) {
                DB::transaction(function () use ($row, &$expired): void {
                    $membership = Membership::query()->lockForUpdate()->find($row->id);

                    if ($membership === null || ! in_array($membership->status, [MembershipStatus::Active, MembershipStatus::Suspended], true) || $membership->expires_at->isFuture()) {
                        return;
                    }

                    $from = $membership->status;
                    $membership->status = MembershipStatus::Expired;
                    $membership->save();

                    MembershipStatusHistory::create([
                        'membership_id' => $membership->id,
                        'from_status' => $from,
                        'to_status' => MembershipStatus::Expired,
                        'reason' => 'Membership term ended',
                        'changed_by_user_id' => null,
                    ]);

                    MembershipExpired::dispatch($membership->id);
                    $expired++;
                });
            }
        });

        return $expired;
    }
}
