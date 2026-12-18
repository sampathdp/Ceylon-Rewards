<?php

declare(strict_types=1);

namespace App\Modules\Verification\Http\Controllers;

use App\Modules\Identity\Models\CustomerProfile;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Verification\Actions\VerifyCardCredential;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationDisplay;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Http\Requests\VerifyCardRequest;
use App\Modules\Verification\Http\Resources\MembershipProfileResource;
use App\Modules\Verification\Http\Resources\VerificationResource;
use App\Modules\Verification\Models\VerificationLog;
use App\Modules\Verification\Support\VerificationOutcome;
use App\Modules\Verification\Support\VerificationThrottle;
use App\Shared\Http\Problems\ProblemException;
use App\Shared\Security\IpHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public card verification (QR and NFC both resolve here, via the website page).
 * Anonymous by design: a partner points a phone at a card and must see the answer at
 * once. Safety comes from the credential being a 128-bit random secret, strict rate
 * limits, a lockout for repeated wrong tokens, and answers that say as little as possible.
 */
final class VerifyController
{
    public function store(VerifyCardRequest $request, VerifyCardCredential $verify, VerificationThrottle $throttle): VerificationResource
    {
        return new VerificationResource($this->check($request, $verify, $throttle));
    }

    /**
     * The fuller membership profile behind a scan, for a signed-in user (a partner). Same checks, limits
     * and verdicts as `store`; the extra detail is only ever returned for an ACTIVE verdict.
     */
    public function profile(VerifyCardRequest $request, VerifyCardCredential $verify, VerificationThrottle $throttle): MembershipProfileResource
    {
        return new MembershipProfileResource($this->check($request, $verify, $throttle));
    }

    private function check(VerifyCardRequest $request, VerifyCardCredential $verify, VerificationThrottle $throttle): VerificationOutcome
    {
        $ip = $request->ip();
        $ipHash = IpHasher::ip($ip);

        if (($wait = $throttle->lockedFor($ipHash)) !== null) {
            if ($throttle->shouldLogLockout($ipHash)) {
                VerificationLog::create([
                    'channel' => VerificationChannel::Qr, 'result' => VerificationResult::RateLimited, 'ip_hash' => $ipHash, 'verified_at' => now(),
                ]);
            }

            throw new ProblemException(429, 'rate_limited', 'Too many requests', 'Too many invalid verification attempts. Try again later.', ['Retry-After' => (string) $wait]);
        }

        $channel = $request->validated('via') === 'nfc' ? VerificationChannel::Nfc : VerificationChannel::Qr;
        $outcome = $verify->verify((string) $request->validated('token'), $channel, ip: $ip);

        // Only unknown or malformed tokens count as guessing; real cards in real use never do.
        if ($outcome->display === VerificationDisplay::Invalid && $outcome->card === null) {
            $throttle->recordInvalid($ipHash);
        }

        return $outcome;
    }

    /**
     * The photo for an ACTIVE verdict, behind a short-lived signed link. Not a general
     * photo endpoint: the file must be a CURRENT profile or verification photo of a customer, so a
     * replaced or removed photo stops being reachable at once.
     */
    public function photo(Request $request, string $media): StreamedResponse
    {
        // Looked up here, not by route binding: bindings run BEFORE the signature check, so an unsigned
        // request would get 404 for an unknown id and 403 for a known one, which tells a prober which ids exist.
        $media = MediaFile::query()->where('public_id', $media)->first();
        abort_if($media === null, 404);

        // Card scans link the verification photo; the admin customer screen links both.
        $isCurrentPhoto = CustomerProfile::query()->where('verification_photo_media_file_id', $media->id)
            ->orWhere('photo_media_file_id', $media->id)->exists();
        abort_unless($isCurrentPhoto && Storage::disk($media->disk)->exists($media->path), 404);

        return Storage::disk($media->disk)->response($media->path, null, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="photo.jpg"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
