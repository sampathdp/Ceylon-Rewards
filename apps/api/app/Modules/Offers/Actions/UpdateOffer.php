<?php

declare(strict_types=1);

namespace App\Modules\Offers\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Offers\Models\PartnerOffer;
use App\Shared\Enums\LifecycleStatus;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;

/** Partial update of an offer's content and window. An expired offer is history and cannot be edited. */
final class UpdateOffer
{
    private const FIELDS = ['title', 'summary', 'description', 'cta_label', 'cta_url', 'starts_at', 'ends_at', 'is_featured', 'display_order'];

    public function __construct(private readonly AuditLogger $audit) {}

    /** @param  array<string, mixed>  $data */
    public function __invoke(PartnerOffer $offer, array $data): PartnerOffer
    {
        return DB::transaction(function () use ($offer, $data): PartnerOffer {
            $locked = PartnerOffer::query()->lockForUpdate()->findOrFail($offer->id);

            if ($locked->status === LifecycleStatus::Expired) {
                throw ProblemException::conflict('offer_expired', 'An expired offer cannot be edited.');
            }

            $locked->fill(array_intersect_key($data, array_flip(self::FIELDS)));

            $old = [];
            $new = [];
            foreach ($locked->getDirty() as $field => $value) {
                $old[$field] = $locked->getOriginal($field);
                $new[$field] = $value;
            }

            if ($new !== []) {
                $locked->save();
                $this->audit->record('offer.updated', $locked, $old, $new);
            }

            return $locked;
        });
    }
}
