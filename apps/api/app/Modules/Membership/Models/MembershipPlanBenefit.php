<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipPlanBenefit extends Model
{
    protected $table = 'membership_plan_benefits';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['membership_plan_id', 'body', 'sort_order'];

    /** @return BelongsTo<MembershipPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }
}
