<?php

declare(strict_types=1);

namespace App\Modules\Access\Models;

use App\Modules\Identity\Models\AdminProfile;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * @property bool $is_system
 */
#[UseFactory(RoleFactory::class)]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected $table = 'roles';

    /** @var list<string> */
    protected $fillable = ['name', 'label', 'description', 'is_system'];

    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Permission, $this> */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions', 'role_id', 'permission_id');
    }

    /** @return BelongsToMany<AdminProfile, $this> */
    public function admins(): BelongsToMany
    {
        return $this->belongsToMany(AdminProfile::class, 'user_roles', 'role_id', 'user_id');
    }
}
