<?php

declare(strict_types=1);

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $weekday
 */
class PartnerLocationHour extends Model
{
    protected $table = 'partner_location_hours';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['partner_location_id', 'weekday', 'opens_at', 'closes_at'];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
        ];
    }

    /** @return BelongsTo<PartnerLocation, $this> */
    public function location(): BelongsTo
    {
        return $this->belongsTo(PartnerLocation::class, 'partner_location_id');
    }
}
