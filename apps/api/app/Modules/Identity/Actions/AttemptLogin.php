<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use App\Shared\Http\Middleware\EnforceAdminSessionLifetime;
use App\Shared\Http\Middleware\RequireAdminMfa;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

/**
 * The one place a session is created, for both surfaces.
 *
 * - Wrong password, unknown email, suspended account and "right password but wrong
 *   surface" all produce the same 401 `invalid_credentials` after the same amount of
 *   hashing work, so neither the response nor its timing says which one it was.
 * - The session id is regenerated on success (session fixation).
 * - Admin sessions never use "remember me" and record their absolute start time.
 * - The attempt is recorded (hashed IP / identifier only; never the password).
 */
final class AttemptLogin
{
    private static ?string $dummyHash = null;

    public function __construct(private readonly AuthEventRecorder $events) {}

    public function __invoke(Request $request, string $guard, string $email, string $password, bool $remember = false): User
    {
        $auth = Auth::guard($guard);
        $remember = $guard === 'customer' && $remember;

        if (! $auth->attempt(['email' => $email, 'password' => $password], $remember)) {
            $this->failed($guard, $email, $password);

            throw ProblemException::invalidCredentials();
        }

        $request->session()->regenerate();
        if ($guard === 'admin') {
            $request->session()->put(EnforceAdminSessionLifetime::SESSION_KEY, now()->timestamp);
            $request->session()->forget(RequireAdminMfa::SESSION_KEY);
        }

        /** @var User $user */
        $user = $auth->user();
        // For admins, password acceptance is only the first factor. The MFA endpoint records
        // login_succeeded after the second factor; customers finish signing in here.
        if ($guard === 'customer') {
            $user->forceFill(['last_login_at' => now()])->save();
            $this->events->record(AuthenticationEventType::LoginSucceeded, $user, $email);
        }

        return $user;
    }

    /**
     * Checks a customer's email and password without starting a session (mobile-app sign-in).
     * Same failure response, timing equalisation and event recording as a session login.
     */
    public function customerWithoutSession(string $email, string $password): User
    {
        $provider = Auth::createUserProvider('customers');
        $user = $provider?->retrieveByCredentials(['email' => $email]);

        if (! $user instanceof User || ! $provider->validateCredentials($user, ['password' => $password])) {
            $this->failed('customer', $email, $password);

            throw ProblemException::invalidCredentials();
        }

        $provider->rehashPasswordIfRequired($user, ['password' => $password]);
        $user->forceFill(['last_login_at' => now()])->save();
        $this->events->record(AuthenticationEventType::LoginSucceeded, $user, $email);

        return $user;
    }

    private function failed(string $guard, string $email, string $password): void
    {
        $provider = Auth::createUserProvider((string) config("auth.guards.{$guard}.provider"));
        $known = $provider?->retrieveByCredentials(['email' => $email]);

        if ($known === null) {
            // No account to compare against: burn the same time a real check would.
            Hash::check($password, self::$dummyHash ??= Hash::make('not-a-real-password'));
        }

        $this->events->record(
            AuthenticationEventType::LoginFailed,
            User::query()->where('email', $email)->first(),
            $email,
        );
    }
}
