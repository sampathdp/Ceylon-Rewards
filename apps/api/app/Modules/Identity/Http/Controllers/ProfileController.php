<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Geography\Models\District;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Http\Resources\CustomerResource;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The signed-in customer's own account. There is no id in the URL: the subject is
 * always the authenticated user, so there is nothing to tamper with (no IDOR).
 */
final class ProfileController
{
    public function show(Request $request): CustomerResource
    {
        /** @var User $user */
        $user = $request->user();

        return new CustomerResource($user->load('customerProfile.district'));
    }

    public function update(UpdateProfileRequest $request): CustomerResource
    {
        /** @var User $user */
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data): void {
            if (array_key_exists('phone', $data)) {
                $user->fill(['phone' => $data['phone']])->save();
            }

            $profile = $user->customerProfile()->firstOrFail();
            $profile->fill(array_intersect_key($data, array_flip(['first_name', 'last_name', 'date_of_birth', 'address_line', 'marketing_opt_in'])));
            if (array_key_exists('district', $data)) {
                $profile->district_id = $data['district'] === null ? null : District::query()->where('slug', $data['district'])->value('id');
            }
            $profile->save();
        });

        return new CustomerResource($user->fresh()->load('customerProfile.district'));
    }
}
