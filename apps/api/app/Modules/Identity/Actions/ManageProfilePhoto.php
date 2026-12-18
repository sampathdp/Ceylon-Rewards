<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Media\Services\ImageStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Sets or removes a customer's two private photos:
 *  - the profile photo, optional and chosen by the member (shown in their own account);
 *  - the verification photo, the live selfie from registration or the face photo staff add,
 *    shown when the card is scanned. It is never used as the profile photo.
 * The target is always the given customer's own profile (there is no id to supply).
 */
final class ManageProfilePhoto
{
    public const SIZE = 800;

    private const PROFILE = 'photo_media_file_id';

    private const VERIFICATION = 'verification_photo_media_file_id';

    public function __construct(private readonly ImageStore $images) {}

    public function replace(User $customer, UploadedFile $upload): MediaFile
    {
        return $this->store($customer, $upload, self::PROFILE, 'profile-photos');
    }

    public function remove(User $customer): void
    {
        $this->swap($customer, self::PROFILE, null);
    }

    public function replaceVerification(User $customer, UploadedFile $upload): MediaFile
    {
        return $this->store($customer, $upload, self::VERIFICATION, 'verification-photos');
    }

    private function store(User $customer, UploadedFile $upload, string $column, string $directory): MediaFile
    {
        $new = $this->images->storeSquare($upload, $directory, self::SIZE, $customer);

        try {
            $this->swap($customer, $column, $new);
        } catch (\Throwable $e) {
            $this->images->delete($new); // the profile still points at the old photo

            throw $e;
        }

        return $new;
    }

    /** Points `$column` at `$new` (or nothing) and deletes the file it pointed at before. */
    private function swap(User $customer, string $column, ?MediaFile $new): void
    {
        $oldId = DB::transaction(function () use ($customer, $column, $new): ?int {
            $profile = $customer->customerProfile()->lockForUpdate()->firstOrFail();
            $oldId = $profile->getAttribute($column);
            $profile->setAttribute($column, $new?->id);
            $profile->save();

            return $oldId === null ? null : (int) $oldId;
        });

        $old = $oldId === null ? null : MediaFile::query()->find($oldId);
        if ($old !== null) {
            $this->images->delete($old);
        }
    }
}
