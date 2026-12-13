<?php

declare(strict_types=1);

namespace App\Modules\Media\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Media\Enums\MediaVisibility;
use App\Modules\Media\Models\MediaFile;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The only code that writes uploaded images to a disk (ADR-0007).
 *
 * An upload is never stored as received. The bytes are sniffed (not the client's
 * MIME or file name), decoded to prove they are a real image, size-limited
 * before decoding (a decompression-bomb guard), rotated per EXIF, cropped to a
 * square, and re-encoded as JPEG. Re-encoding drops EXIF (GPS, device, time) and
 * any payload hidden in the file. The storage key is server-generated, and the
 * client's file name is not kept (it can contain personal data).
 */
final class ImageStore
{
    public const MIN_SIDE = 256;

    public const MAX_SIDE = 4096;

    public const MAX_BYTES = 2_097_152; // 2 MiB

    /** Detected image types we accept. */
    private const ALLOWED = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

    /** @param  string  $disk  one of the media disks (config/filesystems.php) */
    public function __construct(private readonly string $disk = 'private_media') {}

    /**
     * Stores `$file` as a private square JPEG of `$size` pixels.
     *
     * @throws ValidationException when the upload is not an acceptable image
     */
    public function storeSquare(UploadedFile $file, string $directory, int $size, ?User $uploader, string $field = 'photo', MediaVisibility $visibility = MediaVisibility::Private): MediaFile
    {
        $bytes = $this->read($file, $field);
        $jpeg = $this->encode($bytes, $size, $field);

        $path = trim($directory, '/').'/'.Str::ulid().'.jpg';
        Storage::disk($this->disk)->put($path, $jpeg);

        try {
            return MediaFile::create([
                'disk' => $this->disk,
                'path' => $path,
                'original_name' => 'photo.jpg',
                'mime_type' => 'image/jpeg',
                'extension' => 'jpg',
                'size_bytes' => strlen($jpeg),
                'sha256' => hash('sha256', $jpeg),
                'width' => $size,
                'height' => $size,
                'alt_text' => null,
                'visibility' => $visibility,
                'uploaded_by_user_id' => $uploader?->id,
            ]);
        } catch (Throwable $e) {
            // Compensating delete: never leave a file nobody points to.
            Storage::disk($this->disk)->delete($path);

            throw $e;
        }
    }

    /**
     * Stores `$file` keeping its aspect ratio, scaled down to fit `$maxSide` (website images and logos).
     * Same guarantees as storeSquare: sniffed, decoded, re-encoded, metadata dropped. PNG sources stay
     * PNG so logo transparency survives; JPEG and WebP become JPEG.
     *
     * @throws ValidationException when the upload is not an acceptable image
     */
    public function storeContained(UploadedFile $file, string $directory, int $maxSide, ?User $uploader, string $field = 'file', MediaVisibility $visibility = MediaVisibility::Public, int $maxBytes = 5_242_880): MediaFile
    {
        $path = $file->getRealPath();
        $size = $path === false ? false : filesize($path);
        if ($path === false || $size === false || $size === 0 || $size > $maxBytes) {
            throw $this->invalid($field, sprintf('The image must be a non-empty file of at most %d MB.', intdiv($maxBytes, 1_048_576)));
        }
        $bytes = (string) file_get_contents($path);
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], self::ALLOWED, true)) {
            throw $this->invalid($field, 'The image must be a JPEG, PNG or WebP picture.');
        }
        [$width, $height, $type] = $info;
        if ($width < 16 || $height < 16 || $width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw $this->invalid($field, sprintf('The image must be between 16 and %d pixels on each side.', self::MAX_SIDE));
        }
        $source = @imagecreatefromstring($bytes);
        if (! $source instanceof GdImage) {
            throw $this->invalid($field, 'The file is not a valid image.');
        }
        $source = $this->orient($source, $bytes, $type);
        $scale = min(1, $maxSide / max(imagesx($source), imagesy($source)));
        $w = max(1, (int) round(imagesx($source) * $scale));
        $h = max(1, (int) round(imagesy($source) * $scale));
        $canvas = imagecreatetruecolor($w, $h);
        $png = $type === IMAGETYPE_PNG;
        if ($png) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            imagefill($canvas, 0, 0, (int) imagecolorallocatealpha($canvas, 0, 0, 0, 127));
        } else {
            imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        }
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $w, $h, imagesx($source), imagesy($source));

        ob_start();
        $png ? imagepng($canvas, null, 7) : imagejpeg($canvas, null, 85);
        $encoded = (string) ob_get_clean();
        if ($encoded === '') {
            throw $this->invalid($field, 'The image could not be processed.');
        }
        $extension = $png ? 'png' : 'jpg';
        $key = trim($directory, '/').'/'.Str::ulid().'.'.$extension;
        Storage::disk($this->disk)->put($key, $encoded);

        try {
            return MediaFile::create([
                'disk' => $this->disk, 'path' => $key, 'original_name' => 'image.'.$extension,
                'mime_type' => $png ? 'image/png' : 'image/jpeg', 'extension' => $extension,
                'size_bytes' => strlen($encoded), 'sha256' => hash('sha256', $encoded),
                'width' => $w, 'height' => $h, 'alt_text' => null,
                'visibility' => $visibility, 'uploaded_by_user_id' => $uploader?->id,
            ]);
        } catch (Throwable $e) {
            Storage::disk($this->disk)->delete($key);

            throw $e;
        }
    }

    /** Deletes the file, then its row. Safe to call for a file that is already gone. */
    public function delete(MediaFile $file): void
    {
        Storage::disk($file->disk)->delete($file->path);
        $file->delete();
    }

    private function read(UploadedFile $file, string $field): string
    {
        $path = $file->getRealPath();
        $size = $path === false ? false : filesize($path);

        if ($path === false || $size === false || $size === 0 || $size > self::MAX_BYTES) {
            throw $this->invalid($field, 'The image must be a non-empty file of at most 2 MB.');
        }

        $bytes = file_get_contents($path);

        return $bytes === false ? throw $this->invalid($field, 'The image could not be read.') : $bytes;
    }

    private function encode(string $bytes, int $size, string $field): string
    {
        // Header-only inspection: dimensions are known before any pixel memory is allocated.
        $info = @getimagesizefromstring($bytes);
        if ($info === false || ! in_array($info[2], self::ALLOWED, true)) {
            throw $this->invalid($field, 'The image must be a JPEG, PNG or WebP picture.');
        }
        [$width, $height] = $info;
        if ($width < self::MIN_SIDE || $height < self::MIN_SIDE || $width > self::MAX_SIDE || $height > self::MAX_SIDE) {
            throw $this->invalid($field, sprintf('The image must be between %d and %d pixels on each side.', self::MIN_SIDE, self::MAX_SIDE));
        }

        $source = @imagecreatefromstring($bytes);
        if (! $source instanceof GdImage) {
            throw $this->invalid($field, 'The file is not a valid image.');
        }

        $source = $this->orient($source, $bytes, $info[2]);
        $side = min(imagesx($source), imagesy($source));
        $square = imagecrop($source, [
            'x' => intdiv(imagesx($source) - $side, 2),
            'y' => intdiv(imagesy($source) - $side, 2),
            'width' => $side,
            'height' => $side,
        ]);
        if (! $square instanceof GdImage) {
            throw $this->invalid($field, 'The image could not be processed.');
        }

        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255)); // flatten transparency onto white
        imagecopyresampled($canvas, $square, 0, 0, 0, 0, $size, $size, $side, $side);

        ob_start();
        imagejpeg($canvas, null, 85);
        $jpeg = (string) ob_get_clean();

        return $jpeg === '' ? throw $this->invalid($field, 'The image could not be processed.') : $jpeg;
    }

    /** Applies the EXIF orientation (phones store portrait shots rotated), since EXIF is dropped later. */
    private function orient(GdImage $image, string $bytes, int $type): GdImage
    {
        if ($type !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotated = match ($orientation) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated instanceof GdImage ? $rotated : $image;
    }

    private function invalid(string $field, string $message): ValidationException
    {
        return ValidationException::withMessages([$field => [$message]]);
    }
}
