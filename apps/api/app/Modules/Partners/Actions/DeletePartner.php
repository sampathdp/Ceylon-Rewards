<?php

declare(strict_types=1);

namespace App\Modules\Partners\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Partners\Models\Partner;
use Illuminate\Support\Facades\DB;

/** Soft-deletes a partner (recoverable; its slug stays reserved). The policy already refuses active partners. */
final class DeletePartner
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(Partner $partner): void
    {
        DB::transaction(function () use ($partner): void {
            $partner->delete();
            $this->audit->record('partner.deleted', $partner, ['status' => $partner->status->value], null);
        });
    }
}
