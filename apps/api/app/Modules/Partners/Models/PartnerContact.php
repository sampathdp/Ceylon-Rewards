<?php

declare(strict_types=1);

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property bool $is_primary
 */
class PartnerContact extends Model
{
    protected $table = 'partner_contacts';

    /** @var list<string> */
    protected $fillable = ['partner_id', 'name', 'role_title', 'email', 'phone', 'is_primary'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    /** @return BelongsTo<Partner, $this> */
    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }
}
