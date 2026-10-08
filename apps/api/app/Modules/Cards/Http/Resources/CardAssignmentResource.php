<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Resources;

use App\Modules\Cards\Models\CardAssignment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CardAssignment */
class CardAssignmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'membership' => $this->whenLoaded('membership', fn () => ['id' => $this->membership->public_id, 'membership_number' => $this->membership->membership_number]),
            'assigned_at' => $this->assigned_at->toIso8601ZuluString(),
            'unassigned_at' => $this->unassigned_at?->toIso8601ZuluString(),
            'end_reason' => $this->end_reason,
            'reason' => $this->reason,
        ];
    }
}
