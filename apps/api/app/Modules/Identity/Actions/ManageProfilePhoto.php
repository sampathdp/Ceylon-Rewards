<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Media\Services\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Sets or removes the signed-in customer's own profile photo. The target is always
 * the customer's own profile (there is no id to supply); the photo is private and
 * served only back to its owner.
 */
final class ManageProfilePhoto
{
    public const SIZE = 800;

    public function __construct(private readonly ImageStore $images) {}

    public function replace(User $customer, UploadedFile $upload): MediaFile
    {
        $new = $this->images->storeSquare($upload, 'profile-photos', self::SIZE, $customer);

        try {
            $old = DB::transaction(function () use ($customer, $new): ?MediaFile {
                $profile = $customer->customerProfile()->with('photo')->lockForUpdate()->firstOrFail();
                $old = $profile->photo;
                $profile->photo_media_file_id = $new->id;
                $profile->save();

                return $old;
            });
        } catch (\Throwable $e) {
            $this->images->delete($new); // the profile still points at the old photo

            throw $e;
        }

        if ($old !== null) {
            $this->images->delete($old);
        }

        return $new;
    }

    public function remove(User $customer): void
    {
        $old = DB::transaction(function () use ($customer): ?MediaFile {
            $profile = $customer->customerProfile()->with('photo')->lockForUpdate()->firstOrFail();
            $old = $profile->photo;
            $profile->photo_media_file_id = null;
            $profile->save();

            return $old;
        });

        if ($old !== null) {
            $this->images->delete($old);
        }
    }
}
