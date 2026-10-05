<?php

declare(strict_types=1);

namespace App\Modules\Geography\Models;

use Database\Factories\DistrictFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(DistrictFactory::class)]
class District extends Model
{
    /** @use HasFactory<DistrictFactory> */
    use HasFactory;

    protected $table = 'districts';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['province_id', 'name', 'slug'];

    /** @return BelongsTo<Province, $this> */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id');
    }
}
