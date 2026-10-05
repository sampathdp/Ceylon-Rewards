<?php

declare(strict_types=1);

namespace App\Modules\Offers\Models;

use App\Modules\Media\Models\MediaFile;
use App\Modules\Offers\Enums\OfferMediaRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property OfferMediaRole $role
 */
class OfferMedia extends Model
{
    protected $table = 'offer_media';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['partner_offer_id', 'special_offer_id', 'media_file_id', 'role', 'sort_order'];

    protected function casts(): array
    {
        return [
            'role' => OfferMediaRole::class,
        ];
    }

    /** @return BelongsTo<PartnerOffer, $this> */
    public function partnerOffer(): BelongsTo
    {
        return $this->belongsTo(PartnerOffer::class, 'partner_offer_id');
    }

    /** @return BelongsTo<SpecialOffer, $this> */
    public function specialOffer(): BelongsTo
    {
        return $this->belongsTo(SpecialOffer::class, 'special_offer_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'media_file_id');
    }
}
