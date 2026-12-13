<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Me;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Http\Controllers\Me\MyMembershipController;
use App\Modules\Offers\Http\Resources\OfferPublicResource;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationCatalogue;
use App\Modules\Partners\Http\Resources\PartnerPublicResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The signed-in member's organization and its catalogue. Also served at the legacy `me/programme` paths. */
final class MyOrganizationController
{
    public function show(Request $request): JsonResponse
    {
        $organization = self::of($request->user());
        if ($organization === null) {
            return response()->json(['data' => null])->header('Cache-Control', 'private, no-store');
        }
        $organization->loadMissing(['settings', 'branding.logo.file', 'website']);

        return response()->json(['data' => self::summary($organization)])->header('Cache-Control', 'private, no-store');
    }

    public function partners(Request $request, OrganizationCatalogue $catalogue): JsonResponse
    {
        $organization = self::of($request->user(), true);
        if ($organization === null || ! $organization->isActive()) {
            return response()->json(['data' => []])->header('Cache-Control', 'private, no-store');
        }

        return PartnerPublicResource::collection($catalogue->partners($organization)->orderBy('business_name')->paginate(25))->response()
            ->header('Cache-Control', 'private, no-store');
    }

    public function offers(Request $request, OrganizationCatalogue $catalogue): JsonResponse
    {
        $organization = self::of($request->user(), true);
        if ($organization === null || ! $organization->isActive()) {
            return response()->json(['data' => []])->header('Cache-Control', 'private, no-store');
        }

        return OfferPublicResource::collection($catalogue->offers($organization)->orderByDesc('starts_at')->paginate(25))->response()
            ->header('Cache-Control', 'private, no-store');
    }

    /** The member's organization: the current membership's, else the account's (null = platform). */
    public static function of(mixed $user, bool $preferMembership = false): ?Organization
    {
        if (! $user instanceof User) {
            return null;
        }
        if ($preferMembership && ($membership = MyMembershipController::current($user)) !== null) {
            return $membership->organization;
        }
        $id = $user->customerProfile?->organization_id;

        return $id === null ? Organization::platform() : Organization::query()->find($id);
    }

    /** @return array<string, mixed> */
    public static function summary(Organization $o): array
    {
        $o->loadMissing(['settings', 'branding.logo.file', 'website']);

        return [
            'id' => $o->public_id, 'slug' => $o->slug, 'name' => $o->name, 'is_platform' => $o->is_platform,
            'primary_color' => $o->branding->color_primary ?? '#DFB74A',
            'secondary_color' => $o->branding->color_secondary ?? '#060608',
            'logo_url' => $o->branding?->logo?->url(),
            'website_path' => ! $o->is_platform && $o->website?->status === 'published' && $o->isActive() ? '/'.$o->slug : null,
            'eligibility_fields' => $o->settings->eligibility_fields ?? [],
            'accepting_applications' => $o->acceptsApplications(),
        ];
    }
}
