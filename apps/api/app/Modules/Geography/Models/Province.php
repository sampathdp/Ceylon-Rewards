<?php

declare(strict_types=1);

namespace App\Modules\Geography\Models;

use Database\Factories\ProvinceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[UseFactory(ProvinceFactory::class)]
class Province extends Model
{
    /** @use HasFactory<ProvinceFactory> */
    use HasFactory;

    protected $table = 'provinces';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['name'];

    /** @return HasMany<District, $this> */
    public function districts(): HasMany
    {
        return $this->hasMany(District::class, 'province_id');
    }
}
