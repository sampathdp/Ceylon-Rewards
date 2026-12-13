<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use Illuminate\Database\Eloquent\Model;

class ProgrammeImportRow extends Model
{
    protected $table = 'programme_import_rows';

    protected $fillable = ['programme_import_id', 'row_number', 'employee_number', 'email', 'error_code'];

    protected function casts(): array
    {
        return ['email' => 'encrypted'];
    }
}
