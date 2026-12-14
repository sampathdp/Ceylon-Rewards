<?php

declare(strict_types=1);

namespace App\Modules\Identity\Auth;

use App\Modules\Identity\Models\CustomerAccessToken;
use App\Modules\Identity\Models\User;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Bearer tokens for the customer mobile app.
 *
 * - The token is 48 random characters behind a `crt_` prefix; only its SHA-256 hash is stored,
 *   so a database leak exposes no usable token.
 * - A token dies after `idle_days` without use, at its absolute `expires_at`, on sign-out, when
 *   the password changes or is reset, and when the account is suspended. The user is resolved
 *   through the typed customer provider, so a suspended account or an admin can never authenticate.
 * - Each account keeps at most `max_per_user` devices; the least recently used is dropped.
 */
final class CustomerTokens
{
    public const PREFIX = 'crt_';

    /** Request attribute holding the CustomerAccessToken that authenticated the request. */
    public const ATTRIBUTE = 'customer_access_token';

    /** @return array{token: string, expires_at: Carbon} */
    public function issue(User $user, string $deviceName): array
    {
        $raw = self::PREFIX.Str::random(48);
        $now = now();

        $token = new CustomerAccessToken(['name' => Str::limit(trim($deviceName) ?: 'Mobile device', 100, '')]);
        $token->forceFill([
            'user_id' => $user->id,
            'token_hash' => self::hash($raw),
            'last_used_at' => $now,
            'expires_at' => $now->copy()->addDays((int) config('security.mobile_tokens.absolute_days')),
        ])->save();

        $this->prune($user);

        return ['token' => $raw, 'expires_at' => $token->expires_at];
    }

    /** Resolves the request's bearer token to an active customer, or null. Never throws. */
    public function authenticate(Request $request, ?UserProvider $provider): ?User
    {
        $raw = $request->bearerToken();
        if ($provider === null || ! is_string($raw) || ! str_starts_with($raw, self::PREFIX) || strlen($raw) > 100) {
            return null;
        }

        $token = CustomerAccessToken::query()->where('token_hash', self::hash($raw))->first();
        if ($token === null) {
            return null;
        }

        $now = now();
        $idleLimit = $now->copy()->subDays((int) config('security.mobile_tokens.idle_days'));
        if ($token->expires_at->lte($now) || $token->last_used_at->lt($idleLimit)) {
            $token->delete();

            return null;
        }

        $user = $provider->retrieveById($token->user_id);
        if (! $user instanceof User) {
            return null;
        }

        // Touch at most once a minute: the idle clock needs no finer grain, and most requests stay read-only.
        if ($token->last_used_at->lt($now->copy()->subMinute())) {
            $token->forceFill(['last_used_at' => $now])->saveQuietly();
        }

        $request->attributes->set(self::ATTRIBUTE, $token);

        return $user;
    }

    public static function current(Request $request): ?CustomerAccessToken
    {
        $token = $request->attributes->get(self::ATTRIBUTE);

        return $token instanceof CustomerAccessToken ? $token : null;
    }

    /** Ends every mobile sign-in of the user, optionally keeping one (the device that asked). */
    public function revokeAll(User $user, ?CustomerAccessToken $except = null): void
    {
        CustomerAccessToken::query()->where('user_id', $user->id)
            ->when($except !== null, static fn ($q) => $q->whereKeyNot($except->id))
            ->delete();
    }

    public static function hash(string $raw): string
    {
        return hash('sha256', $raw);
    }

    private function prune(User $user): void
    {
        $keep = CustomerAccessToken::query()->where('user_id', $user->id)
            ->orderByDesc('last_used_at')->orderByDesc('id')
            ->limit((int) config('security.mobile_tokens.max_per_user'))->pluck('id');

        CustomerAccessToken::query()->where('user_id', $user->id)->whereNotIn('id', $keep)->delete();
    }
}
