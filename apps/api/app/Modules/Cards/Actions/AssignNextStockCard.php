<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\CardStock;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Services\OrganizationInvites;
use Illuminate\Support\Facades\DB;

/**
 * Gives a membership the next UNASSIGNED card from its own organization's manufactured stock (lowest id
 * first, which is generation order: CR-0001, CR-0002, ... or ACME-0001, ACME-0002, ...). This is the only way a sale gets a physical card: nothing is
 * minted with a new number, so every card a member holds is one that came out of a batch.
 *
 * The card whose registration link this member signed up with is given first; a card someone else
 * signed up with is skipped. (A card whose link nobody has used yet is ordinary stock.)
 *
 * Returns the outcome so the caller can tell staff what happened: `assigned`, `already_has_card`,
 * or `out_of_stock` (the membership is fine, there is simply no card to give yet).
 */
final class AssignNextStockCard
{
    public const ASSIGNED = 'assigned';

    public const ALREADY_HAS_CARD = 'already_has_card';

    public const OUT_OF_STOCK = 'out_of_stock';

    public function __construct(private readonly AssignCard $assign, private readonly OrganizationInvites $invites) {}

    /** @return array{outcome: string, card: MembershipCard|null} */
    public function __invoke(User $actor, Membership $membership, string $reason = 'Assigned from stock when the membership was created'): array
    {
        return DB::transaction(function () use ($actor, $membership, $reason): array {
            $locked = Membership::query()->lockForUpdate()->findOrFail($membership->id);

            if ($locked->status === MembershipStatus::Cancelled) {
                return ['outcome' => self::OUT_OF_STOCK, 'card' => null];
            }

            $current = MembershipCard::query()->where('membership_id', $locked->id)->where('kind', CardKind::Physical->value)
                ->whereIn('status', [CardStatus::Active->value, CardStatus::Pending->value, CardStatus::Blocked->value])->first();
            if ($current !== null) {
                return ['outcome' => self::ALREADY_HAS_CARD, 'card' => $current];
            }

            // A card reserved by the registration link this member signed up with comes first.
            $reserved = $this->invites->reservedCardFor((int) $locked->customer_id, (int) $locked->organization_id);
            if ($reserved !== null) {
                return ['outcome' => self::ASSIGNED, 'card' => ($this->assign)($actor, $reserved, $locked, 'Reserved by the registration link the member signed up with')];
            }

            // SKIP LOCKED: two sales at the same moment take two different cards instead of waiting on one.
            // Cards someone already registered with are kept for that member.
            $next = CardStock::ofOrganization(MembershipCard::query(), (int) $locked->organization_id)
                ->where('kind', CardKind::Physical->value)
                ->where('status', CardStatus::Unassigned->value)
                ->whereNotNull('card_batch_id')
                ->whereNotIn('id', OrganizationInvite::query()->holdingCard()->select('membership_card_id'))
                ->whereNotIn('card_number', self::heldNumbers((int) $locked->organization_id))
                ->orderBy('id')
                ->lock('for update skip locked')
                ->first();

            if ($next === null) {
                return ['outcome' => self::OUT_OF_STOCK, 'card' => null];
            }

            return ['outcome' => self::ASSIGNED, 'card' => ($this->assign)($actor, $next, $locked, $reason)];
        });
    }

    /** @return list<string> CR-0001 .. CR-00NN, kept for hand-picking. Organization stock holds nothing back. */
    private static function heldNumbers(int $organizationId): array
    {
        $held = (int) config('security.cards.held_numbers');
        if ($held < 1 || $organizationId !== Organization::platformId()) {
            return [];
        }

        return array_map(static fn (int $n): string => sprintf('CR-%04d', $n), range(1, $held));
    }
}
