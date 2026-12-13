<?php

declare(strict_types=1);

namespace App\Modules\Membership\Http\Controllers\Me;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Http\Resources\MyMembershipResource;
use App\Modules\Membership\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's own membership. No id in the URL: the query starts from
 * the authenticated user, so there is nothing to tamper with.
 */
final class MyMembershipController
{
    public function index(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $memberships = Membership::query()->where('customer_id', $user->id)
            ->with(['plan:id,public_id,code,name,description', 'organization.branding.logo.file'])
            ->orderByDesc('id')->get();

        return response()->json(['data' => MyMembershipResource::collection($memberships)->resolve($request)]);
    }

    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $membership = self::current($user);

        return response()->json(['data' => $membership === null ? null : (new MyMembershipResource($membership))->resolve($request)]);
    }

    /** The live membership if there is one, otherwise the most recent. Always the user's own. */
    public static function current(User $user): ?Membership
    {
        return Membership::query()
            ->where('customer_id', $user->id)
            ->with(['plan:id,public_id,code,name,description', 'organization.branding.logo.file'])
            ->orderByRaw('live_slot IS NULL')
            ->orderByDesc('id')
            ->first();
    }
}
