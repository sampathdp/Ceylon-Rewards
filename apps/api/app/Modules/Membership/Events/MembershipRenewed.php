<?php

declare(strict_types=1);

namespace App\Modules\Membership\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** A membership's term was extended (or an expired one reactivated). */
final class MembershipRenewed implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $membershipId) {}
}
