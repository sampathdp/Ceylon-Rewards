<?php

declare(strict_types=1);

namespace App\Modules\Membership\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/** The scheduled expiry job ended a membership whose term had passed. */
final class MembershipExpired implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public readonly int $membershipId) {}
}
