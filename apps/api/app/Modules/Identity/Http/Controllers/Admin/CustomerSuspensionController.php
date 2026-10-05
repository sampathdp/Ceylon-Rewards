<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Admin;

use App\Modules\Identity\Actions\SuspendCustomer;
use App\Modules\Identity\Http\Requests\SuspendCustomerRequest;
use App\Modules\Identity\Http\Resources\AdminCustomerResource;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Gate;

final class CustomerSuspensionController
{
    public function store(SuspendCustomerRequest $request, User $customer, SuspendCustomer $suspend): AdminCustomerResource
    {
        Gate::authorize('suspendCustomer', $customer);

        $reason = $request->validated('reason');

        return new AdminCustomerResource(
            $suspend->suspend($customer, is_string($reason) ? $reason : null)->load('customerProfile'),
        );
    }

    public function destroy(SuspendCustomerRequest $request, User $customer, SuspendCustomer $suspend): AdminCustomerResource
    {
        Gate::authorize('suspendCustomer', $customer);

        $reason = $request->validated('reason');

        return new AdminCustomerResource(
            $suspend->reinstate($customer, is_string($reason) ? $reason : null)->load('customerProfile'),
        );
    }
}
