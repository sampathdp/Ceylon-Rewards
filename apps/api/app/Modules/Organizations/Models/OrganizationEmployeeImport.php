<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * CSV employee import preview and commit history (formerly programme_imports).
 *
 * @property int $id
 * @property string $public_id
 * @property int $organization_id
 * @property int|null $uploaded_by_user_id
 * @property string $status
 * @property int $success_count
 * @property int $skipped_count
 * @property int $failed_count
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class OrganizationEmployeeImport extends Model
{
    use HasPublicId;

    protected $table = 'organization_employee_imports';

    /** @var list<string> */
    protected $fillable = ['organization_id', 'uploaded_by_user_id', 'success_count', 'skipped_count', 'failed_count'];

    /** @return HasMany<OrganizationEmployeeImportRow, $this> */
    public function rows(): HasMany
    {
        return $this->hasMany(OrganizationEmployeeImportRow::class, 'programme_import_id');
    }
}
