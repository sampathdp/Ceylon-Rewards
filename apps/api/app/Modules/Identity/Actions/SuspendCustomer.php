<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Identity\Auth\CustomerTokens;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Suspends or reinstates a customer account (`customers.suspend`).
 *
 * The status change takes effect on the customer's very next request: the auth
 * provider only resolves active accounts, so their session stops working
 * immediately, with no session cleanup needed. Every change is audited.
 */
final class SuspendCustomer
{
    public function __construct(private readonly AuditLogger $audit, private readonly CustomerTokens $tokens) {}

    public function suspend(User $customer, ?string $reason = null): User
    {
        return $this->transition($customer, UserStatus::Suspended, 'customer.suspended', $reason);
    }

    public function reinstate(User $customer, ?string $reason = null): User
    {
        return $this->transition($customer, UserStatus::Active, 'customer.reinstated', $reason);
    }

    private function transition(User $customer, UserStatus $to, string $action, ?string $reason): User
    {
        return DB::transaction(function () use ($customer, $to, $action, $reason): User {
            $locked = User::query()->customers()->lockForUpdate()->findOrFail($customer->id);

            if (! $locked->status->canTransitionTo($to)) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} account cannot become {$to->value}.");
            }

            $from = $locked->status;
            $locked->forceFill(['status' => $to])->save();
            if ($to === UserStatus::Suspended) {
                // Sessions stop on the next request (typed provider); mobile tokens are removed outright.
                $this->tokens->revokeAll($locked);
            }

            $this->audit->record($action, $locked, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason]);

            return $locked;
        });
    }
}
