<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Models;

use App\Shared\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProgrammeImport extends Model
{
    use HasPublicId;

    protected $table = 'programme_imports';

    protected $fillable = ['membership_programme_id', 'uploaded_by_user_id', 'success_count', 'skipped_count', 'failed_count'];

    /** @return HasMany<ProgrammeImportRow, $this> */
    public function rows(): HasMany
    {
        return $this->hasMany(ProgrammeImportRow::class, 'programme_import_id');
    }
}
