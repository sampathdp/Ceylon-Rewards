<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Access\Models\Role;
use Database\Factories\AdminProfileFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property string|null $mfa_secret
 * @property string|null $mfa_recovery_codes
 * @property Carbon|null $mfa_confirmed_at
 */
#[UseFactory(AdminProfileFactory::class)]
class AdminProfile extends Model
{
    /** @use HasFactory<AdminProfileFactory> */
    use HasFactory;

    protected $table = 'admin_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    /** @var array<string, mixed> */
    protected $attributes = [
        'user_type' => 'admin',
    ];

    /** @var list<string> */
    protected $fillable = ['display_name', 'job_title', 'phone'];

    /** @var list<string> */
    protected $hidden = ['mfa_secret', 'mfa_recovery_codes'];

    protected function casts(): array
    {
        return [
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted',
            'mfa_confirmed_at' => 'datetime',
            'mfa_version' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsToMany<Role, $this> */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')->withPivot('assigned_at');
    }
}
