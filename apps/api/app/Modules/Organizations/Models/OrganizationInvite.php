<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A single-use registration link into one organization. The secret in the link is never
 * stored: only its SHA-256 hash (`token_hash`), written by OrganizationInvites.
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property string $token_hash
 * @property string|null $email
 * @property string|null $name
 * @property Carbon $expires_at
 * @property Carbon|null $emailed_at
 * @property Carbon|null $accepted_at
 * @property int|null $accepted_user_id
 * @property Carbon|null $revoked_at
 * @property int|null $revoked_by_user_id
 * @property int|null $created_by_user_id
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class OrganizationInvite extends Model
{
    use HasPublicId;

    protected $table = 'organization_invites';

    /** @var list<string> */
    protected $fillable = ['email', 'name', 'expires_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'emailed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Organization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /** pending, accepted, revoked or expired. */
    public function state(): string
    {
        return match (true) {
            $this->accepted_at !== null => 'accepted',
            $this->revoked_at !== null => 'revoked',
            $this->expires_at->isPast() => 'expired',
            default => 'pending',
        };
    }

    public function isUsable(): bool
    {
        return $this->state() === 'pending';
    }
}
