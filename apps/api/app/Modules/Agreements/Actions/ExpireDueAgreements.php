<?php

declare(strict_types=1);

namespace App\Modules\Agreements\Actions;

use App\Modules\Agreements\Enums\AgreementEventType;
use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Agreements\Models\PartnerAgreement;
use App\Modules\Agreements\Models\PartnerAgreementEvent;
use Illuminate\Support\Facades\DB;

/** Moves active agreements past their end date to `expired`, with an event row. Idempotent. */
final class ExpireDueAgreements
{
    public function __invoke(): int
    {
        $expired = 0;

        PartnerAgreement::query()->dueForExpiry()->select('id')->chunkById(200, function ($agreements) use (&$expired): void {
            foreach ($agreements as $row) {
                DB::transaction(function () use ($row, &$expired): void {
                    $agreement = PartnerAgreement::query()->lockForUpdate()->find($row->id);

                    if ($agreement === null || $agreement->status !== AgreementStatus::Active || $agreement->ends_at === null || $agreement->ends_at->isFuture()) {
                        return;
                    }

                    $agreement->status = AgreementStatus::Expired;
                    $agreement->save();

                    PartnerAgreementEvent::create([
                        'partner_agreement_id' => $agreement->id,
                        'event' => AgreementEventType::Expired,
                        'from_status' => AgreementStatus::Active,
                        'to_status' => AgreementStatus::Expired,
                        'actor_user_id' => null,
                        'note' => 'Agreement end date reached',
                    ]);

                    $expired++;
                });
            }
        });

        return $expired;
    }
}
