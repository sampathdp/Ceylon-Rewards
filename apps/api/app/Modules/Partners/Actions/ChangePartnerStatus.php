<?php

declare(strict_types=1);

namespace App\Modules\Partners\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Moves a partner through its lifecycle (draft -> active -> inactive/suspended ...).
 * The allowed moves live on PartnerStatus. The first activation stamps `published_at`.
 */
final class ChangePartnerStatus
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(Partner $partner, PartnerStatus $to, ?string $reason = null): Partner
    {
        return DB::transaction(function () use ($partner, $to, $reason): Partner {
            $locked = Partner::query()->lockForUpdate()->findOrFail($partner->id);

            if (! $locked->status->canTransitionTo($to)) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} partner cannot become {$to->value}.");
            }

            $from = $locked->status;
            $locked->forceFill(['status' => $to]);
            if ($to === PartnerStatus::Active && $locked->published_at === null) {
                $locked->published_at = now();
            }
            $locked->save();

            $this->audit->record('partner.status_changed', $locked, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason]);

            return $locked;
        });
    }
}
