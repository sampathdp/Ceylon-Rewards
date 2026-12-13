<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Access\Enums\Ability;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Corporate\Services\ProgrammeAccess;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Http\Controllers\Admin\MembershipController;
use App\Modules\Membership\Http\Resources\MembershipAdminResource;
use App\Modules\Membership\Models\Membership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CorporateMembershipController
{
    public function index(Request $request, MembershipProgramme $programme, ProgrammeAccess $access): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $access->require($actor, $programme, Ability::CorporateMembershipsView);
        $query = Membership::query()->where('membership_programme_id', $programme->id)->with(MembershipController::WITH);
        if ($request->filled('status')) {
            $status = (string) $request->input('status');
            abort_unless(in_array($status, ['pending', 'active', 'expired', 'suspended', 'cancelled'], true), 422);
            $query->where('status', $status);
        }

        return MembershipAdminResource::collection($query->orderByDesc('id')->paginate(25))->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
