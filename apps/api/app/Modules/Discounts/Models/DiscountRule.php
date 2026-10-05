<?php

declare(strict_types=1);

namespace App\Modules\Discounts\Models;

use App\Modules\Discounts\Enums\DiscountRuleKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property DiscountRuleKind $kind
 * @property int|null $amount_minor
 * @property int|null $weekday
 */
class DiscountRule extends Model
{
    protected $table = 'discount_rules';

    /** @var list<string> */
    protected $fillable = ['partner_discount_id', 'kind', 'amount_minor', 'weekday', 'note'];

    protected function casts(): array
    {
        return [
            'kind' => DiscountRuleKind::class,
            'amount_minor' => 'integer',
            'weekday' => 'integer',
        ];
    }

    /** @return BelongsTo<PartnerDiscount, $this> */
    public function discount(): BelongsTo
    {
        return $this->belongsTo(PartnerDiscount::class, 'partner_discount_id');
    }
}
