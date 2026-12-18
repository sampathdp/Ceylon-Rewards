<?php

declare(strict_types=1);

namespace App\Modules\Partners\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Communication\Enums\NotificationChannel;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Communication\Models\Notification;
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

            if ($from === PartnerStatus::Draft && $to === PartnerStatus::Active && $locked->source === 'self') {
                $this->notifyOwners($locked);
            }

            return $locked;
        });
    }

    /** Tells the submitting owner(s) their business was approved and is now live. */
    private function notifyOwners(Partner $partner): void
    {
        foreach ($partner->owners()->get() as $owner) {
            $notification = new Notification([
                'user_id' => $owner->id,
                'channel' => NotificationChannel::InApp,
                'type' => 'partner.approved',
                'subject' => 'Your business was approved',
                'body' => "{$partner->business_name} is now live on Ceylon Rewards.",
            ]);
            $notification->forceFill(['status' => NotificationStatus::Sent, 'sent_at' => now()])->save();
        }
    }
}
