<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Http\Controllers\Me\MyMembershipController;
use App\Modules\Offers\Http\Resources\OfferPublicResource;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Http\Controllers\Public\PartnerController;
use App\Modules\Partners\Http\Resources\PartnerPublicResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class MyProgrammeCatalogueController
{
    public function programme(Request $request): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $programme = $customer->customerProfile->programme;
        if ($programme === null) {
            return response()->json(['data' => null]);
        }

        return response()->json(['data' => [
            'id' => $programme->public_id, 'slug' => $programme->slug, 'name' => $programme->name,
            'primary_color' => $programme->primary_color, 'secondary_color' => $programme->secondary_color,
            'logo_url' => $programme->logo?->publicUrl(), 'eligibility_fields' => $programme->eligibility_fields ?? [],
            'accepting_applications' => $programme->acceptsApplications(),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function partners(Request $request): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $membership = MyMembershipController::current($customer);
        $programme = $membership === null ? $customer->customerProfile->programme : $membership->programme;
        if ($programme === null || $programme->status !== 'active' || ($programme->organization !== null && $programme->organization->status !== 'active')) {
            return response()->json(['data' => []]);
        }
        $query = PartnerController::publicQuery();
        if ($programme->slug !== 'ceylon-rewards') {
            $query->whereIn('id', DB::table('programme_partner_assignments')->select('partner_id')
                ->where('membership_programme_id', $programme->id));
        }

        return PartnerPublicResource::collection($query->orderBy('business_name')->paginate(25))->response()
            ->header('Cache-Control', 'private, no-store');
    }

    public function offers(Request $request): JsonResponse
    {
        /** @var User $customer */
        $customer = $request->user();
        $membership = MyMembershipController::current($customer);
        $programme = $membership === null ? $customer->customerProfile->programme : $membership->programme;
        if ($programme === null || $programme->status !== 'active' || ($programme->organization !== null && $programme->organization->status !== 'active')) {
            return response()->json(['data' => []]);
        }
        $query = PartnerOffer::query()->active()->whereHas('partner', static fn ($q) => $q->active())
            ->with(['partner:id,public_id,slug,business_name,cover_media_file_id', 'partner.cover', 'partner.categories', 'discount']);
        if ($programme->slug !== 'ceylon-rewards') {
            $query->whereIn('id', DB::table('programme_offer_assignments')->select('partner_offer_id')
                ->where('membership_programme_id', $programme->id));
            $query->whereIn('partner_id', DB::table('programme_partner_assignments')->select('partner_id')
                ->where('membership_programme_id', $programme->id));
        }

        return OfferPublicResource::collection($query->orderByDesc('starts_at')->paginate(25))->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
