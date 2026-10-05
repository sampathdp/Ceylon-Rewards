<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers;

use App\Modules\Identity\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;

/**
 * Target of the emailed link. The route is `signed` (tamper-proof, expiring) and the
 * user is addressed by public id; the hash additionally binds the link to the email
 * address it was sent to. On success the browser is sent to a fixed front-end page
 * (the destination is never taken from the request).
 */
final class VerifyEmailController
{
    public function __invoke(User $user, string $hash): RedirectResponse
    {
        abort_unless($user->isCustomer() && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->away(rtrim((string) config('api.frontends.web'), '/').'/account?email_verified=1');
    }
}
