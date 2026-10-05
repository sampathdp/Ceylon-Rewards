<?php

declare(strict_types=1);

namespace App\Modules\Audit\Services;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Identity\Models\User;
use App\Shared\Security\IpHasher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Writes the admin/security audit trail (who, what, when, which entity).
 *
 * Callers pass only the fields that changed, never whole models. As a second line
 * of defence, any key that looks like a secret is dropped before storage, so a
 * careless caller cannot put a password or token into the log.
 */
final class AuditLogger
{
    /** Keys (substring match, case-insensitive) that must never be stored. */
    private const SECRET_KEYS = ['password', 'token', 'secret', 'mfa', 'remember', 'credential', 'authorization', 'cookie', 'otp'];

    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function record(string $action, Model $subject, ?array $old = null, ?array $new = null, ?User $actor = null): AuditLog
    {
        $actor ??= $this->request->user();
        $publicId = $subject->getAttribute('public_id');

        return AuditLog::create([
            'actor_user_id' => $actor instanceof User ? $actor->id : null,
            'action' => $action,
            'subject_type' => Str::snake(class_basename($subject)),
            'subject_id' => (int) $subject->getKey(),
            'subject_public_id' => $publicId === null ? null : (string) $publicId,
            'old_values' => $old === null ? null : $this->scrub($old),
            'new_values' => $new === null ? null : $this->scrub($new),
            'request_id' => $this->requestId(),
            'ip_hash' => IpHasher::ip($this->request->ip()),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function scrub(array $values): array
    {
        $clean = [];
        foreach ($values as $key => $value) {
            if ($this->isSecretKey((string) $key)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->scrub($value) : $value;
        }

        return $clean;
    }

    private function isSecretKey(string $key): bool
    {
        $key = strtolower($key);
        foreach (self::SECRET_KEYS as $secret) {
            if (str_contains($key, $secret)) {
                return true;
            }
        }

        return false;
    }

    private function requestId(): ?string
    {
        $id = $this->request->attributes->get('request_id');

        // audit_logs.request_id is CHAR(26) (a ULID); a client-supplied id of another shape is not stored.
        return is_string($id) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $id) === 1 ? $id : null;
    }
}
