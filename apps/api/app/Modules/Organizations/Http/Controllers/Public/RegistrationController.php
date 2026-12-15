<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Public;

use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Services\OrganizationInvites;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Organizations currently accepting registrations (replaces `public/programmes`, which stays as an alias). */
final class RegistrationController
{
    public function index(): JsonResponse
    {
        $organizations = Organization::query()->where('status', 'active')
            ->whereHas('settings', static fn ($q) => $q->where('registration_enabled', true))
            ->with(['settings', 'branding.logo.file'])->orderByDesc('is_platform')->orderBy('name')->get();

        return response()->json(['data' => $organizations->map(self::present(...))->values()])->header('Cache-Control', 'public, max-age=60');
    }

    /**
     * What a registration invite link opens: the organization it joins, and the email it is for.
     * The secret is sent in the body, never in the address, so it stays out of access logs.
     */
    public function invite(Request $request, OrganizationInvites $invites): JsonResponse
    {
        $data = $request->validate(['invite' => ['required', 'string', 'max:100']]);
        $invite = $invites->require($data['invite']);
        $organization = $invite->organization()->with(['settings', 'branding.logo.file'])->firstOrFail();
        if (! $organization->isActive()) {
            throw OrganizationInvites::invalid();
        }

        return response()->json(['data' => [
            'organization' => self::present($organization),
            'email' => $invite->email,
            'card_number' => $invite->card?->card_number,
            'expires_at' => $invite->expires_at?->toIso8601ZuluString(),
        ]])->header('Cache-Control', 'no-store');
    }

    /** @return array<string, mixed> */
    private static function present(Organization $o): array
    {
        return [
            'slug' => $o->slug, 'name' => $o->name, 'description' => $o->description, 'is_platform' => $o->is_platform,
            'primary_color' => $o->branding->color_primary ?? '#DFB74A',
            'secondary_color' => $o->branding->color_secondary ?? '#060608',
            'logo_url' => $o->branding?->logo?->url(),
            'landing_content' => $o->settings?->landing_content,
            'eligibility_fields' => $o->settings->eligibility_fields ?? [],
        ];
    }
}
