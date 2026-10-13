<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Gives the customer a fresh QR credential for their own DIGITAL card (ADR-0008). A printed
 * card is a separate row with its own credential and is never touched by this.
 *
 * Only a hash of the credential is stored, so a lost QR cannot be re-displayed:
 * showing one means issuing a new one, which invalidates every earlier QR for
 * this card. The card row is created on first use. Customers can never revive a
 * card that staff blocked, marked lost, or have not yet activated, and never get
 * a credential while the membership is not entitled (active and inside its term).
 */
final class IssueCardCredential
{
    public const NOT_ENTITLED = 'membership_not_active';

    public const CARD_UNAVAILABLE = 'card_not_active';

    public const DISABLED = 'digital_card_disabled';

    /**
     * Why no QR can be shown for this membership right now, or null when one can.
     * The single source of the rule, shared by the card view and the issue action.
     */
    public static function blockedReason(Membership $membership): ?string
    {
        if (config('security.cards.digital_enabled') !== true) {
            return self::DISABLED;
        }
        if (! self::entitled($membership)) {
            return self::NOT_ENTITLED;
        }

        $unusable = MembershipCard::query()->where('membership_id', $membership->id)->where('kind', CardKind::Digital->value)
            ->whereIn('status', [CardStatus::Pending->value, CardStatus::Blocked->value, CardStatus::Lost->value])
            ->exists();

        return $unusable ? self::CARD_UNAVAILABLE : null;
    }

    public static function entitled(Membership $membership): bool
    {
        return $membership->isEntitled();
    }

    /** @return string the raw credential token, shown once and never stored */
    public function __invoke(User $customer, Membership $membership): string
    {
        return DB::transaction(function () use ($customer, $membership): string {
            // The membership must be this customer's own: the check is repeated here, not only in the controller.
            $locked = Membership::query()->where('customer_id', $customer->id)->lockForUpdate()->findOrFail($membership->id);

            $reason = self::blockedReason($locked);
            if ($reason !== null) {
                throw ProblemException::conflict($reason, match ($reason) {
                    self::NOT_ENTITLED => 'Your membership is not active, so your card cannot be shown.',
                    self::DISABLED => 'Digital cards are not available. Use your Ceylon Rewards card.',
                    default => 'Your card is not available for digital use. Please contact support.',
                });
            }

            $credential = CardCredentials::generate();
            $card = MembershipCard::query()->where('membership_id', $locked->id)->where('kind', CardKind::Digital->value)->where('status', CardStatus::Active->value)->lockForUpdate()->first();

            if ($card === null) {
                $card = $this->create($locked, $credential);
                $this->event($card, CardEventType::Issued, null, CardStatus::Active, $customer);
            } else {
                $card->forceFill(['credential_hash' => $credential['hash'], 'credential_hint' => $credential['hint']])->save();
                $this->event($card, CardEventType::CredentialRotated, CardStatus::Active, CardStatus::Active, $customer);
            }

            return $credential['token'];
        });
    }

    /** @param  array{token: string, hash: string, hint: string}  $credential */
    private function create(Membership $membership, array $credential): MembershipCard
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                $card = new MembershipCard([
                    'membership_id' => $membership->id,
                    'card_number' => CardCredentials::generateCardNumber(),
                    'credential_hash' => $credential['hash'],
                    'credential_hint' => $credential['hint'],
                    'issued_at' => now(),
                    'activated_at' => now(),
                ]);
                $card->forceFill(['kind' => CardKind::Digital, 'status' => CardStatus::Active])->save();

                return $card;
            } catch (UniqueConstraintViolationException $e) {
                // A random 13-digit collision is astronomically unlikely; a retry is cheap. Anything else is real.
                if ($attempt >= 3 || ! str_contains($e->getMessage(), 'uq_membership_cards_number')) {
                    throw $e;
                }
            }
        }
    }

    private function event(MembershipCard $card, CardEventType $type, ?CardStatus $from, CardStatus $to, User $actor): void
    {
        MembershipCardEvent::create([
            'membership_card_id' => $card->id,
            'event' => $type,
            'from_status' => $from,
            'to_status' => $to,
            'actor_user_id' => $actor->id,
            'reason' => 'Digital card credential issued by the member',
        ]);
    }
}
