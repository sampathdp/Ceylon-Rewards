<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions;

use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Services\AuthEventRecorder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ends the session on the given surface and rotates its tokens. */
final class LogoutUser
{
    public function __construct(private readonly AuthEventRecorder $events) {}

    public function __invoke(Request $request, string $guard): void
    {
        $user = Auth::guard($guard)->user();

        Auth::guard($guard)->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user instanceof User) {
            $this->events->record(AuthenticationEventType::Logout, $user);
        }
    }
}
