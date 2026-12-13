<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Http\Controllers;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Corporate\Models\MembershipProgramme;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Enums\MediaVisibility;
use App\Modules\Media\Services\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ProgrammeLogoController
{
    public function __invoke(Request $request, MembershipProgramme $programme, AuditLogger $audit): JsonResponse
    {
        $request->validate(['logo' => ['required', 'file', 'image', 'max:2048']]);
        /** @var User $actor */
        $actor = $request->user();
        $store = new ImageStore('public_media');
        $new = $store->storeSquare($request->file('logo'), 'programme-logos', 512, $actor, 'logo', MediaVisibility::Public);
        try {
            $old = DB::transaction(function () use ($programme, $new, $audit, $actor) {
                $locked = MembershipProgramme::query()->with('logo')->whereKey($programme->id)->lockForUpdate()->firstOrFail();
                $old = $locked->logo;
                $locked->forceFill(['logo_media_file_id' => $new->id])->save();
                $audit->record('membership_programme.logo_updated', $locked, null, ['logo_id' => $new->public_id], $actor);

                return $old;
            });
        } catch (Throwable $e) {
            $store->delete($new);
            throw $e;
        }
        if ($old !== null) {
            $store->delete($old);
        }

        return response()->json(['data' => ['logo_url' => $new->publicUrl()]]);
    }
}
