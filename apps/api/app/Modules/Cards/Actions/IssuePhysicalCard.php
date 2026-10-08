<?php

declare(strict_types=1);

namespace App\Modules\Cards\Actions;

use App\Modules\Audit\Services\AuditLogger;
use App\Modules\Cards\Enums\CardEventType;
use App\Modules\Cards\Enums\CardKind;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Models\MembershipCardEvent;
use App\Modules\Cards\Support\CardAssignments;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Issues the membership's physical card: a new card number and a fresh secret. The
 * software never prints or encodes anything; it hands staff the verification address
 * ONCE (as returned data) so a card printer or NFC tag programmer can use it. Only a
 * hash is stored, so it cannot be shown again: lost secret means a replacement card.
 */
final class IssuePhysicalCard
{
    public function __construct(private readonly AuditLogger $audit) {}

    /** @return array{card: MembershipCard, token: string} */
    public function __invoke(User $actor, Membership $membership): array
    {
        return DB::transaction(function () use ($actor, $membership): array {
            $locked = Membership::query()->lockForUpdate()->findOrFail($membership->id);

            if ($locked->status === MembershipStatus::Cancelled) {
                throw ProblemException::conflict('membership_cancelled', 'A cancelled membership cannot be given a card.');
            }
            if (MembershipCard::query()->where('membership_id', $locked->id)->where('kind', CardKind::Physical->value)->where('status', CardStatus::Active->value)->exists()) {
                throw ProblemException::conflict('card_already_active', 'This membership already has an active physical card. Replace it instead.');
            }

            $credential = CardCredentials::generate();
            $card = self::insert($locked, CardKind::Physical, CardStatus::Active, $credential);

            $card->forceFill(['assigned_at' => now()])->save();
            CardAssignments::open($card, $locked->id, $actor, 'Physical card issued');

            MembershipCardEvent::create([
                'membership_card_id' => $card->id, 'event' => CardEventType::Issued, 'from_status' => null, 'to_status' => CardStatus::Active,
                'actor_user_id' => $actor->id, 'reason' => 'Physical card issued',
            ]);
            $this->audit->record('card.issued', $card, null, ['kind' => 'physical', 'status' => 'active'], $actor);

            return ['card' => $card, 'token' => $credential['token']];
        });
    }

    /**
     * Inserts a card with a fresh Luhn card number (retrying the astronomically unlikely collision).
     *
     * @param  array{token: string, hash: string, hint: string}  $credential
     */
    public static function insert(Membership $membership, CardKind $kind, CardStatus $status, array $credential): MembershipCard
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                $card = new MembershipCard([
                    'membership_id' => $membership->id,
                    'card_number' => CardCredentials::generateCardNumber(),
                    'credential_hash' => $credential['hash'],
                    'credential_hint' => $credential['hint'],
                    'issued_at' => now(),
                    'activated_at' => $status === CardStatus::Active ? now() : null,
                ]);
                $card->forceFill(['kind' => $kind, 'status' => $status])->save();

                return $card;
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3 || ! str_contains($e->getMessage(), 'uq_membership_cards_number')) {
                    throw $e;
                }
            }
        }
    }
}
