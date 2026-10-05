<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Models;

use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Partners\Models\Partner;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\PartnerAgreementFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property AgreementStatus $status
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $signed_at
 * @property Carbon|null $terminated_at
 */
#[UseFactory(PartnerAgreementFactory::class)]
class PartnerAgreement extends Model
{
    /** @use HasFactory<PartnerAgreementFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'partner_agreements';

    /** @var list<string> */
    protected $fillable = ['partner_id', 'reference', 'starts_at', 'ends_at', 'signed_at', 'signed_by_name', 'document_media_file_id', 'terminated_at', 'termination_reason'];

    protected function casts(): array
    {
        return [
            'status' => AgreementStatus::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'signed_at' => 'datetime',
            'terminated_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'document_media_file_id');
    }

    /** @return HasMany<PartnerAgreementEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(PartnerAgreementEvent::class, 'partner_agreement_id');
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeDueForExpiry(Builder $query): void
    {
        $query->where('status', AgreementStatus::Active->value)->whereNotNull('ends_at')->where('ends_at', '<=', now());
    }
}
