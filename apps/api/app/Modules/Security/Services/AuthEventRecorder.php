<?php

declare(strict_types=1);

namespace App\Modules\Security\Services;

use App\Modules\Identity\Models\User;
use App\Modules\Security\Enums\AuthenticationEventType;
use App\Modules\Security\Models\AuthenticationEvent;
use App\Shared\Security\IpHasher;
use Illuminate\Http\Request;

/**
 * Records login/logout/password events for throttling analysis and investigations.
 * Stores hashes of the IP, user agent and attempted identifier, never the raw
 * values and never any password.
 */
final class AuthEventRecorder
{
    public function __construct(private readonly Request $request) {}

    public function record(AuthenticationEventType $event, ?User $user = null, ?string $attemptedEmail = null): void
    {
        AuthenticationEvent::create([
            'user_id' => $user?->id,
            'identifier_hash' => $attemptedEmail === null ? null : IpHasher::identifier($attemptedEmail),
            'event' => $event,
            'ip_hash' => IpHasher::ip($this->request->ip()),
            'user_agent_hash' => IpHasher::userAgent($this->request->userAgent()),
            'occurred_at' => now(),
        ]);
    }
}
