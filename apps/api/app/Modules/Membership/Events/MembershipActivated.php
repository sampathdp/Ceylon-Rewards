<?php

declare(strict_types=1);

namespace App\Modules\Membership\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A membership became active for the first time (admin created it). Carries only
 * the id: listeners run on a queue and load fresh state, never a stale snapshot.
 */
final class MembershipActivated implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $membershipId) {}
}
