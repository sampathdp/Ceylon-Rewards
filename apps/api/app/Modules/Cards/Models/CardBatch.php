<?php

declare(strict_types=1);

namespace App\Modules\Cards\Models;

use App\Modules\Cards\Enums\CardBatchStatus;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property CardBatchStatus $status
 * @property Carbon|null $exported_at
 */
class CardBatch extends Model
{
    use HasPublicId;

    protected $table = 'card_batches';

    /** Mirrors the column defaults so a freshly created batch is complete without a reload. @var array<string, mixed> */
    protected $attributes = ['status' => 'generated', 'generated_count' => 0];

    /** @var list<string> */
    protected $fillable = ['batch_code', 'quantity', 'generated_count', 'manufacturer', 'notes'];

    protected function casts(): array
    {
        return ['status' => CardBatchStatus::class, 'exported_at' => 'datetime'];
    }

    /** @return HasMany<MembershipCard, $this> */
    public function cards(): HasMany
    {
        return $this->hasMany(MembershipCard::class, 'card_batch_id');
    }
}
