<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Http\Controllers\Public;

use App\Modules\Organizations\Models\Organization;
use Illuminate\Http\JsonResponse;

/** Organizations currently accepting registrations (replaces `public/programmes`, which stays as an alias). */
final class RegistrationController
{
    public function index(): JsonResponse
    {
        $organizations = Organization::query()->where('status', 'active')
            ->whereHas('settings', static fn ($q) => $q->where('registration_enabled', true))
            ->with(['settings', 'branding.logo.file'])->orderByDesc('is_platform')->orderBy('name')->get();

        return response()->json(['data' => $organizations->map(static fn (Organization $o): array => [
            'slug' => $o->slug, 'name' => $o->name, 'description' => $o->description, 'is_platform' => $o->is_platform,
            'primary_color' => $o->branding->color_primary ?? '#DFB74A',
            'secondary_color' => $o->branding->color_secondary ?? '#060608',
            'logo_url' => $o->branding?->logo?->url(),
            'landing_content' => $o->settings?->landing_content,
            'eligibility_fields' => $o->settings->eligibility_fields ?? [],
        ])->values()])->header('Cache-Control', 'public, max-age=60');
    }
}
