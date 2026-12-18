<?php

declare(strict_types=1);

namespace App\Modules\Partners\Http\Controllers\Me;

use App\Modules\Identity\Models\User;
use App\Modules\Partners\Actions\SubmitBusinessProfile;
use App\Modules\Partners\Actions\UpdatePartner;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Http\Requests\SubmitBusinessRequest;
use App\Modules\Partners\Http\Requests\UpdateBusinessRequest;
use App\Modules\Partners\Http\Resources\BusinessProfileResource;
use App\Modules\Partners\Models\Partner;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in user's own business profile. No id in the URL: the partner is always found through
 * the caller's ownership link, so nobody can read or edit someone else's business (no IDOR).
 */
final class BusinessProfileController
{
    public function show(Request $request): BusinessProfileResource
    {
        return new BusinessProfileResource($this->owned($request));
    }

    public function store(SubmitBusinessRequest $request, SubmitBusinessProfile $submit): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var array{business_name: string} $data */
        $data = $request->validated();

        $partner = $submit($user, $data)->load(['categories', 'contacts']);

        return (new BusinessProfileResource($partner))->response()->setStatusCode(201);
    }

    public function update(UpdateBusinessRequest $request, UpdatePartner $update): BusinessProfileResource
    {
        /** @var User $user */
        $user = $request->user();
        $partner = $this->owned($request);

        if ($partner->status === PartnerStatus::Suspended) {
            throw new ProblemException(403, 'business_suspended', 'Business suspended', 'This business is suspended. Contact Ceylon Rewards.');
        }

        $data = $request->validated();
        $update($partner, $data);
        SubmitBusinessProfile::saveContact($partner, $user, $data);

        return new BusinessProfileResource($partner->refresh()->load(['categories', 'contacts']));
    }

    private function owned(Request $request): Partner
    {
        /** @var User $user */
        $user = $request->user();

        return $user->ownedPartners()->with(['categories', 'contacts'])->firstOrFail();
    }
}
