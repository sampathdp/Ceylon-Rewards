<?php

declare(strict_types=1);

namespace App\Modules\Cards\Http\Resources;

use App\Modules\Cards\Models\CardBatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CardBatch */
class CardBatchResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->public_id,
            'batch_code' => $this->batch_code,
            'organization' => $this->whenLoaded('organization', fn (): array => [
                'id' => $this->organization->public_id, 'slug' => $this->organization->slug,
                'name' => $this->organization->name, 'is_platform' => (bool) $this->organization->is_platform,
            ]),
            'quantity' => $this->quantity,
            'generated_count' => $this->generated_count,
            'manufacturer' => $this->manufacturer,
            'notes' => $this->notes,
            'status' => $this->status->value,
            'exported_at' => $this->exported_at?->toIso8601ZuluString(),
            'created_at' => $this->created_at?->toIso8601ZuluString(),
        ];
    }
}
