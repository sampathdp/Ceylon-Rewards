<?php

declare(strict_types=1);

namespace App\Modules\Membership\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** An admin suspended a membership; benefits stop immediately. */
final class MembershipSuspended implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $membershipId) {}
}
