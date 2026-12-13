<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Media\Models\MediaFile;
use App\Modules\Membership\Models\Membership;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<array{key: string, label: string, type: string, required: bool}>|null $eligibility_fields
 * @property int $number_padding
 * @property int $next_number
 * @property int $validity_months
 */
class MembershipProgramme extends Model
{
    use HasPublicId;

    protected $fillable = [
        'corporate_organization_id', 'slug', 'code', 'name', 'description',
        'registration_enabled', 'logo_media_file_id', 'primary_color', 'secondary_color',
        'landing_content', 'eligibility_fields', 'number_prefix', 'number_padding',
        'validity_months', 'approval_sla_working_hours',
    ];

    protected function casts(): array
    {
        return [
            'registration_enabled' => 'boolean', 'landing_content' => 'array',
            'eligibility_fields' => 'array', 'number_padding' => 'integer',
            'next_number' => 'integer', 'validity_months' => 'integer',
            'approval_sla_working_hours' => 'integer',
        ];
    }

    /** @return BelongsTo<CorporateOrganization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(CorporateOrganization::class, 'corporate_organization_id');
    }

    /** @return BelongsTo<MediaFile, $this> */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'logo_media_file_id');
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'membership_programme_id');
    }

    /** Admin access: only central programme managers see all records. */
    /** @param Builder<self> $query */
    public function scopeAccessibleTo(Builder $query, User $actor): void
    {
        if ($actor->hasAbility(Ability::ProgrammesManage)) {
            return;
        }
        $query->whereIn('id', static fn ($q) => $q->select('membership_programme_id')
            ->from('programme_user_assignments')->where('admin_user_id', $actor->id));
    }

    public function acceptsApplications(): bool
    {
        return $this->status === 'active' && $this->registration_enabled
            && ($this->organization === null || $this->organization->status === 'active');
    }
}
