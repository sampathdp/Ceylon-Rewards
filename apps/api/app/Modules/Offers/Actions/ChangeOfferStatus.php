<?php

declare(strict_types=1);

namespace App\Modules\Offers\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/**
 * Publishes, pauses or ends an offer. Two business rules besides the transition map:
 * an offer can only go live while its partner is active, and not after its end date.
 */
final class ChangeOfferStatus
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(PartnerOffer $offer, LifecycleStatus $to, ?string $reason = null): PartnerOffer
    {
        return DB::transaction(function () use ($offer, $to, $reason): PartnerOffer {
            $locked = PartnerOffer::query()->with('partner')->lockForUpdate()->findOrFail($offer->id);

            if (! $locked->status->canTransitionTo($to)) {
                throw ProblemException::conflict('invalid_status_transition', "A {$locked->status->value} offer cannot become {$to->value}.");
            }

            if ($to === LifecycleStatus::Active) {
                if ($locked->partner->status !== PartnerStatus::Active) {
                    throw ProblemException::conflict('partner_not_active', 'An offer can only go live while its partner is active.');
                }
                if ($locked->ends_at !== null && $locked->ends_at->isPast()) {
                    throw ProblemException::conflict('offer_window_closed', 'The offer\'s end date has already passed.');
                }
            }

            $from = $locked->status;
            $locked->forceFill(['status' => $to])->save();

            $this->audit->record('offer.status_changed', $locked, ['status' => $from->value], ['status' => $to->value, 'reason' => $reason]);

            return $locked;
        });
    }
}
