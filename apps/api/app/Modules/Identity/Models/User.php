<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Access\Enums\Ability;
use App\Modules\Communication\Models\Notification as InboxNotification;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Enums\UserType;
use App\Modules\Identity\Notifications\ResetCustomerPassword;
use App\Modules\Identity\Notifications\VerifyCustomerEmail;
use App\Modules\Partners\Models\Partner;
use App\Shared\Models\Concerns\HasPublicId;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\RoutesNotifications;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Credentials for customers and admins (ADR-0015). `type` and `status` are not
 * mass-assignable and `type` can never change. Authorization for admins is the
 * union of the abilities of their roles, resolved here; code asks `hasAbility`.
 *
 * @property UserType $type
 * @property UserStatus $status
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $last_login_at
 * @property string $password
 */
#[UseFactory(UserFactory::class)]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasPublicId;
    use RoutesNotifications;

    protected $table = 'users';

    /** @var list<string> */
    protected $fillable = ['email', 'phone', 'password'];

    /** @var list<string> */
    protected $hidden = ['password', 'remember_token'];

    /** @var list<string>|null Per-instance memo; never shared across requests. */
    private ?array $abilityCache = null;

    protected function casts(): array
    {
        return [
            'type' => UserType::class,
            'status' => UserStatus::class,
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** @return HasOne<CustomerProfile, $this> */
    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class, 'user_id');
    }

    /** @return HasOne<AdminProfile, $this> */
    /** @return BelongsToMany<Partner, $this> Businesses this user submitted and may manage (self-service). */
    public function ownedPartners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class, 'partner_owners', 'user_id', 'partner_id')->withTimestamps();
    }

    public function adminProfile(): HasOne
    {
        return $this->hasOne(AdminProfile::class, 'user_id');
    }

    /** @return HasMany<InboxNotification, $this> */
    public function inboxNotifications(): HasMany
    {
        return $this->hasMany(InboxNotification::class, 'user_id');
    }

    protected static function booted(): void
    {
        // The account type is a security boundary (customer vs admin) and never changes.
        static::updating(static function (self $user): void {
            if ($user->isDirty('type')) {
                throw new LogicException('User type is immutable.');
            }
        });
    }

    public function isCustomer(): bool
    {
        return $this->type === UserType::Customer;
    }

    public function isAdmin(): bool
    {
        return $this->type === UserType::Admin;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * Every ability granted through this admin's roles. Customers and inactive
     * accounts have none, whatever rows might exist.
     *
     * @return list<string>
     */
    public function abilities(): array
    {
        if (! $this->isAdmin() || ! $this->isActive()) {
            return [];
        }

        return $this->abilityCache ??= DB::table('user_roles')
            ->join('role_permissions', 'role_permissions.role_id', '=', 'user_roles.role_id')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('user_roles.user_id', $this->id)
            ->distinct()
            ->orderBy('permissions.name')
            ->pluck('permissions.name')
            ->all();
    }

    public function hasAbility(Ability|string $ability): bool
    {
        $name = $ability instanceof Ability ? $ability->value : $ability;

        return in_array($name, $this->abilities(), true);
    }

    public function forgetAbilityCache(): void
    {
        $this->abilityCache = null;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyCustomerEmail);
    }

    /** @param  string  $token */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetCustomerPassword($token));
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeCustomers(Builder $query): void
    {
        $query->where('type', UserType::Customer->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeAdmins(Builder $query): void
    {
        $query->where('type', UserType::Admin->value);
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('status', UserStatus::Active->value);
    }
}
