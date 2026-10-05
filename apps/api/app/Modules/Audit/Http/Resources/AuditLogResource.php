<?php

declare(strict_types=1);

namespace App\Modules\Audit\Http\Resources;

use App\Modules\Audit\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An audit entry for admins with `audit-logs.view`. Entities are identified by their
 * public ULID only; internal ids and hashed IPs stay in the database.
 *
 * @mixin AuditLog
 */
class AuditLogResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'action' => $this->action,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_public_id,
            'actor' => $this->actor === null ? null : ['id' => $this->actor->public_id, 'email' => $this->actor->email],
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'request_id' => $this->request_id,
            'created_at' => $this->created_at->toIso8601ZuluString(),
        ];
    }
}
