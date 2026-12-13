<?php

declare(strict_types=1);

namespace App\Shared\Http\Middleware;

use App\Modules\Identity\Models\User;
use App\Shared\Http\Problems\ProblemException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireAdminMfa
{
    public const SESSION_KEY = 'admin.mfa_verified_user';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('admin');
        if (! $user instanceof User || $user->adminProfile?->mfa_confirmed_at === null) {
            throw ProblemException::forbidden('mfa_enrollment_required', 'Set up administrator MFA to continue.');
        }
        if ($request->session()->get(self::SESSION_KEY) !== $user->id.':'.$user->adminProfile->mfa_version) {
            throw ProblemException::forbidden('mfa_required', 'Complete administrator MFA to continue.');
        }

        return $next($request);
    }
}
