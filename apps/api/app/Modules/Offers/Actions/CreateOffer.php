<?php

declare(strict_types=1);

namespace App\Modules\Offers\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Offers\Models\PartnerOffer;
use App\Modules\Partners\Models\Partner;
use App\Shared\Enums\LifecycleStatus;
use Illuminate\Support\Facades\DB;

/** Creates a partner offer as a draft; it goes live only through ChangeOfferStatus. */
final class CreateOffer
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array{partner_id: string, title: string, summary?: string|null, description?: string|null, cta_label?: string|null, cta_url?: string|null, starts_at?: string|null, ends_at?: string|null, is_featured?: bool, display_order?: int}  $data
     */
    public function __invoke(array $data): PartnerOffer
    {
        return DB::transaction(function () use ($data): PartnerOffer {
            $partner = Partner::query()->where('public_id', $data['partner_id'])->firstOrFail();

            $offer = new PartnerOffer([
                'partner_id' => $partner->id,
                'title' => $data['title'],
                'summary' => $data['summary'] ?? null,
                'description' => $data['description'] ?? null,
                'cta_label' => $data['cta_label'] ?? null,
                'cta_url' => $data['cta_url'] ?? null,
                'starts_at' => $data['starts_at'] ?? now(),
                'ends_at' => $data['ends_at'] ?? null,
                'is_featured' => $data['is_featured'] ?? false,
                'display_order' => $data['display_order'] ?? 0,
            ]);
            $offer->forceFill(['status' => LifecycleStatus::Draft])->save();

            $this->audit->record('offer.created', $offer, null, [
                'partner_id' => $partner->public_id,
                'title' => $offer->title,
                'starts_at' => $offer->starts_at->toIso8601ZuluString(),
                'ends_at' => $offer->ends_at?->toIso8601ZuluString(),
            ]);

            return $offer->refresh();
        });
    }
}
