<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CorporateOrganization extends Model
{
    use HasPublicId;

    protected $fillable = ['slug', 'name', 'description'];

    /** @return HasMany<MembershipProgramme, $this> */
    public function programmes(): HasMany
    {
        return $this->hasMany(MembershipProgramme::class);
    }
}
