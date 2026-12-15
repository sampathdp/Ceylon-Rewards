<?php

declare(strict_types=1);

namespace App\Modules\Organizations\Services;

use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Identity\Models\User;
use App\Modules\Organizations\Models\Organization;
use App\Modules\Organizations\Models\OrganizationInvite;
use App\Modules\Organizations\Notifications\OrganizationInvitation;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Issues and redeems single-use registration links. The secret travels only in the link
 * (`/register?invite=<secret>`); the database keeps its SHA-256 hash, so a leaked table
 * cannot be turned back into working links.
 *
 * Two kinds: links an admin makes for an organization (time limited, optionally for one email), and
 * one link per card made with each card batch (no time limit; it ends when someone registers with it
 * or when the card is given to someone else).
 */
final class OrganizationInvites
{
    /** @return array{invite: OrganizationInvite, link: string} */
    public function create(Organization $organization, User $actor, ?string $email, ?string $name, int $days, bool $send): array
    {
        $secret = self::secret();

        $invite = (new OrganizationInvite)->fill([
            'email' => $email !== null ? mb_strtolower(trim($email)) : null,
            'name' => $name,
            'expires_at' => now()->addDays($days),
        ]);
        $invite->forceFill([
            'organization_id' => $organization->id,
            'token_hash' => self::hash($secret),
            'created_by_user_id' => $actor->id,
        ])->save();

        $link = self::link($secret);
        if ($send && $invite->email !== null) {
            Notification::route('mail', $invite->email)
                ->notify(new OrganizationInvitation($organization->name, $link, $invite->expires_at));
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

    /**
     * One registration link per card of a new batch. Call inside the batch transaction.
     *
     * @param  array<int, string>  $cards  card id => card number
     * @return array<string, string> card number => link (shown once, in the manufacturer export)
     */
    public function forCards(Organization $organization, User $actor, array $cards): array
    {
        $links = [];
        $rows = [];
        $now = now();
        foreach ($cards as $id => $number) {
            $secret = self::secret();
            $links[$number] = self::link($secret);
            $rows[] = [
                'public_id' => (string) Str::ulid(), 'organization_id' => $organization->id, 'token_hash' => self::hash($secret),
                'membership_card_id' => $id, 'expires_at' => null, 'created_by_user_id' => $actor->id,
                'created_at' => $now, 'updated_at' => $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('organization_invites')->insert($chunk);
        }

        return $links;
    }

    /**
     * A card is being given to a membership: its unused link stops working, so nobody else can
     * register for that card. A link someone already registered with is left alone (it is history).
     */
    public static function cardTaken(MembershipCard $card, User $actor): void
    {
        OrganizationInvite::query()->where('membership_card_id', $card->id)->whereNull('accepted_at')->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'revoked_by_user_id' => $actor->id, 'updated_at' => now()]);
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

    private static function secret(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private static function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }
}
