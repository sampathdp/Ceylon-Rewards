<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Me;

use App\Modules\Identity\Actions\ManageProfilePhoto;
use App\Modules\Identity\Http\Requests\UploadPhotoRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The signed-in customer's own profile photo. There is no id anywhere: the photo
 * is whatever the authenticated customer's profile points to. It lives on the
 * private disk and has no public URL, so it can only be fetched through here.
 */
final class ProfilePhotoController
{
    public function show(Request $request): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $photo = $user->customerProfile()->with('photo')->firstOrFail()->photo;

        abort_if($photo === null || ! Storage::disk($photo->disk)->exists($photo->path), 404);

        return Storage::disk($photo->disk)->response($photo->path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="photo.jpg"',
        ]);
    }

    public function store(UploadPhotoRequest $request, ManageProfilePhoto $photos): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $photos->replace($user, $request->file('photo'));

        return response()->json(['data' => ['has_photo' => true]], 201);
    }

    public function destroy(Request $request, ManageProfilePhoto $photos): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $photos->remove($user);

        return response()->json(null, 204);
    }
}
