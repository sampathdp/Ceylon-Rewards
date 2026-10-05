<?php

declare(strict_types=1);

namespace App\Modules\Offers\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Offers\Models\PartnerOffer;
use Illuminate\Support\Facades\DB;

/** Hard-deletes a draft offer (the policy refuses anything that was ever published). Media links cascade. */
final class DeleteOffer
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function __invoke(PartnerOffer $offer): void
    {
        DB::transaction(function () use ($offer): void {
            $this->audit->record('offer.deleted', $offer, ['title' => $offer->title], null);
            $offer->delete();
        });
    }
}
