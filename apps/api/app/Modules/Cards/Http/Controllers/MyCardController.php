<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Controllers;

use App\Modules\Cards\Actions\IssueCardCredential;
use App\Modules\Cards\Support\VerificationUrls;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Http\Controllers\Me\MyMembershipController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The signed-in customer's digital card. Everything is read from the customer's own
 * membership; nothing the client sends selects which card or whose.
 */
final class MyCardController
{
    /**
     * What the card face shows, and nothing else: holder name, membership number,
     * plan, expiry and status. No email, phone, address, birth date, or card number.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $membership = MyMembershipController::current($user);

        if ($membership === null) {
            return response()->json(['data' => null]);
        }

        $profile = $user->customerProfile()->firstOrFail();

        return response()->json(['data' => [
            'holder_name' => $profile->fullName(),
            'membership_number' => $membership->membership_number,
            'plan' => $membership->plan->name,
            'status' => $membership->effectiveStatus()->value,
            'expires_at' => $membership->expires_at->toIso8601ZuluString(),
            'qr_available' => IssueCardCredential::blockedReason($membership) === null,
            'organization' => $owner = $membership->organization === null ? null : [
                'name' => $membership->organization->name,
                'is_platform' => $membership->organization->is_platform,
                'primary_color' => $membership->organization->branding->color_primary ?? '#DFB74A',
                'secondary_color' => $membership->organization->branding->color_secondary ?? '#060608',
                'logo_url' => $membership->organization->branding?->logo?->url(),
            ],
            'programme' => $owner, // deprecated alias of `organization`
        ]]);
    }

    /**
     * Issues a new QR credential and returns what the QR should encode. Any earlier
     * QR for this card stops working (ADR-0008: credentials are stored hashed, so they
     * cannot be shown again, only replaced).
     */
    public function qr(Request $request, IssueCardCredential $issue): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $membership = MyMembershipController::current($user);

        abort_if($membership === null, 404);

        $token = $issue($user, $membership);

        return response()->json(['data' => [
            // The token rides in the URL fragment, which browsers never send to servers (ADR-0008).
            'qr_payload' => VerificationUrls::qr($token),
        ]]);
    }
}
