<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\Organization;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property array<string, mixed>|null $answers
 * @property Carbon|null $submitted_at
 * @property Carbon|null $reviewed_at
 */
class MembershipApplication extends Model
{
    use HasPublicId;

    protected $fillable = ['reference', 'organization_id', 'customer_id', 'answers', 'reason', 'submitted_at', 'reviewed_at', 'membership_id'];

    protected function casts(): array
    {
        return ['answers' => 'encrypted:array', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** @return BelongsTo<Membership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class, 'membership_id');
    }

    /** @return HasMany<ApplicationDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class, 'membership_application_id');
    }

    /** @return HasMany<ApplicationEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(ApplicationEvent::class, 'membership_application_id');
    }
}
