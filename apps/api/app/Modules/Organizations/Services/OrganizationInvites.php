<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\CardBatch;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Notifications\OrganizationInvitation;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\Notification;

/**
 * Issues and redeems single-use registration links. The secret travels only in the link
 * (`/register?invite=<secret>`); the database keeps its SHA-256 hash, so a leaked table
 * cannot be turned back into working links.
 */
final class OrganizationInvites
{
    /** @return array{invite: OrganizationInvite, link: string} */
    public function create(Organization $organization, User $actor, ?string $email, ?string $name, int $days, bool $send, ?MembershipCard $card = null): array
    {
        if ($card !== null) {
            $this->guardCard($card, $organization);
        }
        $secret = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');

        $invite = (new OrganizationInvite)->fill([
            'email' => $email !== null ? mb_strtolower(trim($email)) : null,
            'name' => $name,
            'expires_at' => now()->addDays($days),
        ]);
        $invite->forceFill([
            'organization_id' => $organization->id,
            'token_hash' => self::hash($secret),
            'created_by_user_id' => $actor->id,
            'membership_card_id' => $card?->id,
        ])->save();

        $link = self::link($secret);
        if ($send && $invite->email !== null) {
            Notification::route('mail', $invite->email)
                ->notify(new OrganizationInvitation($organization->name, $link, $invite->expires_at, $card?->card_number));
            $invite->forceFill(['emailed_at' => now()])->save();
        }

        return ['invite' => $invite, 'link' => $link];
    }

    /** The invite behind a link secret, if the link can still be used. */
    public function find(string $secret): ?OrganizationInvite
    {
        $invite = OrganizationInvite::query()->where('token_hash', self::hash($secret))->first();

        return $invite?->isUsable() ? $invite : null;
    }

    /** Same as find(), but refuses an unusable link. */
    public function require(string $secret): OrganizationInvite
    {
        return $this->find($secret) ?? throw self::invalid();
    }

    /**
     * Marks the invite used by this new account. Call inside the transaction that creates the
     * account: the row lock makes two registrations racing on one link end with one account.
     */
    public function redeem(OrganizationInvite $invite, User $user): void
    {
        $locked = OrganizationInvite::query()->whereKey($invite->id)->lockForUpdate()->firstOrFail();
        if (! $locked->isUsable()) {
            throw self::invalid();
        }
        $locked->forceFill(['accepted_at' => now(), 'accepted_user_id' => $user->id])->save();
    }

    /** The organization whose stock a card belongs to, or null for a card that never came from a batch. */
    public static function cardOrganization(MembershipCard $card): ?Organization
    {
        $id = $card->card_batch_id === null ? null : CardBatch::query()->whereKey($card->card_batch_id)->value('organization_id');

        return $id === null ? null : Organization::query()->find($id);
    }

    /**
     * The card held for this customer by an invite they registered with, if it can still be given to
     * a membership of this organization. Used before falling back to the next card in stock.
     */
    public function reservedCardFor(int $customerId, int $organizationId): ?MembershipCard
    {
        $cardId = OrganizationInvite::query()->holdingCard()->where('accepted_user_id', $customerId)
            ->where('organization_id', $organizationId)->latest('accepted_at')->value('membership_card_id');
        if ($cardId === null) {
            return null;
        }

        return MembershipCard::query()->whereKey($cardId)->where('kind', CardKind::Physical->value)
            ->where('status', CardStatus::Unassigned->value)->lockForUpdate()->first();
    }

    /** Only an unassigned stock card of the organization, not already held by another invite, can be reserved. */
    private function guardCard(MembershipCard $card, Organization $organization): void
    {
        $locked = MembershipCard::query()->whereKey($card->id)->lockForUpdate()->firstOrFail();
        if ($locked->kind !== CardKind::Physical || $locked->status !== CardStatus::Unassigned || $locked->card_batch_id === null) {
            throw ProblemException::conflict('card_not_assignable', 'Only an unassigned stock card can get a registration link.');
        }
        if ((int) self::cardOrganization($locked)?->id !== $organization->id) {
            throw ProblemException::conflict('card_organization_mismatch', 'This card is stock of another organization.');
        }
        if (OrganizationInvite::query()->holdingCard()->where('membership_card_id', $locked->id)->exists()) {
            throw ProblemException::conflict('card_already_invited', 'This card already has a registration link. Revoke it first to make a new one.');
        }
    }

    public function revoke(OrganizationInvite $invite, User $actor): void
    {
        $invite->forceFill(['revoked_at' => now(), 'revoked_by_user_id' => $actor->id])->save();
    }

    public static function link(string $secret): string
    {
        return rtrim((string) config('api.frontends.web'), '/').'/register?invite='.$secret;
    }

    public static function invalid(): ProblemException
    {
        return ProblemException::conflict('invite_invalid', 'This invite link has expired or has already been used. Ask for a new one.');
    }

    private static function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }
}
