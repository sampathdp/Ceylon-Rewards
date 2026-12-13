<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Modules\Access\Enums\Ability;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Modules\Membership\Models\MembershipPlan;
use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The tenant. Owns its membership policy, website, plans, applications and assignments.
 * `slug`, `status` and `is_platform` are never mass-assignable: only the actions that own them set them.
 *
 * @property bool $is_platform
 * @property int|null $pages_count withCount aggregate
 * @property int|null $published_pages_count withCount aggregate
 * @property int|null $changed_pages_count withCount aggregate
 * @property string $status
 * @property string $slug
 */
class Organization extends Model
{
    use HasPublicId;

    public const STATUSES = ['active', 'suspended', 'inactive'];

    protected $table = 'organizations';

    /** @var list<string> */
    protected $fillable = ['name', 'legal_name', 'description', 'email', 'phone', 'website_url', 'address'];

    protected function casts(): array
    {
        return ['is_platform' => 'boolean'];
    }

    /** The general Ceylon Rewards scheme (root website). Exactly one exists after migration. */
    public static function platform(): self
    {
        return self::query()->where('is_platform', true)->firstOrFail();
    }

    public static function platformId(): int
    {
        return (int) self::platform()->id;
    }

    /** @return HasOne<OrganizationMembershipSettings, $this> */
    public function settings(): HasOne
    {
        return $this->hasOne(OrganizationMembershipSettings::class);
    }

    /** @return HasOne<OrganizationWebsite, $this> */
    public function website(): HasOne
    {
        return $this->hasOne(OrganizationWebsite::class);
    }

    /** @return HasOne<OrganizationBranding, $this> */
    public function branding(): HasOne
    {
        return $this->hasOne(OrganizationBranding::class);
    }

    /** @return HasMany<OrganizationPage, $this> */
    public function pages(): HasMany
    {
        return $this->hasMany(OrganizationPage::class);
    }

    /** @return HasMany<OrganizationNavigationItem, $this> */
    public function navigationItems(): HasMany
    {
        return $this->hasMany(OrganizationNavigationItem::class);
    }

    /** @return HasMany<OrganizationMedia, $this> */
    public function media(): HasMany
    {
        return $this->hasMany(OrganizationMedia::class);
    }

    /** @return HasMany<MembershipPlan, $this> */
    public function plans(): HasMany
    {
        return $this->hasMany(MembershipPlan::class);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /**
     * Admin scope: central staff (organizations.manage) see every organization, others only the ones
     * they are assigned to. Used for lists; single records go through OrganizationAccess.
     *
     * @param  Builder<self>  $query
     */
    public function scopeAccessibleTo(Builder $query, User $actor): void
    {
        if ($actor->hasAbility(Ability::OrganizationsManage)) {
            return;
        }
        $query->whereIn('id', static fn ($q) => $q->select('organization_id')
            ->from('organization_user_assignments')->where('admin_user_id', $actor->id));
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function acceptsApplications(): bool
    {
        return $this->isActive() && (bool) $this->settings?->registration_enabled;
    }
}
