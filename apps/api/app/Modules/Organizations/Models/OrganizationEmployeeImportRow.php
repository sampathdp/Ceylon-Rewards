<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One validated import row. The foreign key keeps its legacy name `programme_import_id`.
 *
 * @property int $id
 * @property int $programme_import_id
 * @property int $row_number
 * @property string|null $employee_number
 * @property string|null $email
 * @property string $status
 * @property string|null $error_code
 */
class OrganizationEmployeeImportRow extends Model
{
    protected $table = 'organization_employee_import_rows';

    /** @var list<string> */
    protected $fillable = ['programme_import_id', 'row_number', 'employee_number', 'email', 'error_code'];

    protected function casts(): array
    {
        return ['email' => 'encrypted'];
    }
}
