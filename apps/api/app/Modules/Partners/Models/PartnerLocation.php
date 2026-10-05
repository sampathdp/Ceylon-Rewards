<?php

declare(strict_types=1);

namespace App\Modules\Partners\Models;

use App\Modules\Geography\Models\District;
use App\Modules\Partners\Enums\LocationStatus;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\PartnerLocationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property LocationStatus $status
 * @property bool $is_primary
 */
#[UseFactory(PartnerLocationFactory::class)]
class PartnerLocation extends Model
{
    /** @use HasFactory<PartnerLocationFactory> */
    use HasFactory;

    use HasPublicId, SoftDeletes;

    protected $table = 'partner_locations';

    /** @var list<string> */
    protected $fillable = ['partner_id', 'name', 'address_line', 'city', 'district_id', 'latitude', 'longitude', 'phone', 'is_primary'];

    protected function casts(): array
    {
        return [
            'status' => LocationStatus::class,
            'is_primary' => 'boolean',
            'latitude' => 'decimal:6',
            'longitude' => 'decimal:6',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    /** @return BelongsTo<District, $this> */
    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class, 'district_id');
    }

    /** @return HasMany<PartnerLocationHour, $this> */
    public function hours(): HasMany
    {
        return $this->hasMany(PartnerLocationHour::class, 'partner_location_id');
    }
}
