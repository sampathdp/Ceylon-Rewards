<?php

declare(strict_types=1);

namespace App\Modules\Cards\Support;

use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\Eloquent\Builder;

/**
 * Manufactured cards belong to the organization their batch was made for. A member is only ever given
 * a card from their own organization's stock, whichever way the card reaches them (sale, manual
 * assignment, replacement from stock).
 */
final class CardStock
{
    /**
     * Limits a card query to the stock of one organization.
     *
     * @param  Builder<MembershipCard>  $query
     * @return Builder<MembershipCard>
     */
    public static function ofOrganization(Builder $query, int $organizationId): Builder
    {
        return $query->whereIn('card_batch_id', CardBatch::query()->select('id')->where('organization_id', $organizationId));
    }

    /**
     * Refuses a stock card from another organization's batch. A card that never came from a batch
     * (minted for a member before batches existed) carries no organization and is not restricted.
     */
    public static function guardOrganization(MembershipCard $card, Membership $membership): void
    {
        if ($card->card_batch_id === null) {
            return;
        }
        $owner = CardBatch::query()->whereKey($card->card_batch_id)->value('organization_id');
        if ((int) $owner !== (int) $membership->organization_id) {
            throw ProblemException::conflict('card_organization_mismatch', "This card is stock of another organization. Choose a card from the member's own organization.");
        }
    }
}
