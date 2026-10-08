<?php

declare(strict_types=1);

namespace App\Modules\Verification\Actions;

use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Membership\Models\Membership;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerLocation;
use App\Modules\Verification\Enums\VerificationChannel;
use App\Modules\Verification\Enums\VerificationDisplay;
use App\Modules\Verification\Enums\VerificationResult;
use App\Modules\Verification\Models\VerificationLog;
use App\Modules\Verification\Support\VerificationOutcome;
use App\Shared\Security\IpHasher;
use Throwable;

/**
 * Decides whether a presented card credential grants benefits, and logs the attempt.
 *
 * The order is fixed and everything is server-side:
 *   token -> well-formed? -> card by hash -> card status -> account standing -> membership status -> term.
 * The decision comes only from the database and the clock. An expired, suspended,
 * pending or cancelled membership never passes, even if the card is fine and even if
 * the scheduled expiry job has not run yet; a blocked, lost, replaced or unactivated
 * card never passes, whatever its membership.
 *
 * The raw token is hashed immediately and never stored or logged. Every attempt,
 * including malformed and unknown tokens, writes one verification log row (the client
 * address only as a keyed hash).
 */
final class VerifyCardCredential
{
    public function verify(
        string $token,
        VerificationChannel $channel = VerificationChannel::Qr,
        ?Partner $partner = null,
        ?PartnerLocation $location = null,
        ?string $ip = null,
    ): VerificationOutcome {
        $outcome = $this->decide($token);

        try {
            VerificationLog::create([
                'membership_card_id' => $outcome->card?->id,
                'partner_id' => $partner?->id,
                'partner_location_id' => $location?->id,
                'channel' => $channel,
                'result' => $outcome->result,
                'ip_hash' => IpHasher::ip($ip),
                'verified_at' => now(),
            ]);
        } catch (Throwable $e) {
            // A scan must not fail because the log table is unwell (ADR-0010). The failure is reported, the verdict stands.
            report($e);
        }

        return $outcome;
    }

    /** Same decision, reduced to the logged result. Kept for callers that only need pass or fail detail. */
    public function __invoke(
        string $token,
        VerificationChannel $channel = VerificationChannel::Qr,
        ?Partner $partner = null,
        ?PartnerLocation $location = null,
        ?string $ip = null,
    ): VerificationResult {
        return $this->verify($token, $channel, $partner, $location, $ip)->result;
    }

    private function decide(string $token): VerificationOutcome
    {
        // 128-bit token in lowercase hex: anything else cannot be a credential, so do not even look it up.
        if (preg_match('/^[0-9a-f]{32}$/', $token) !== 1) {
            return new VerificationOutcome(VerificationDisplay::Invalid, VerificationResult::Malformed, null);
        }

        $card = MembershipCard::query()->with('membership')->where('credential_hash', CardCredentials::hash($token))->first();
        if ($card === null) {
            return new VerificationOutcome(VerificationDisplay::Invalid, VerificationResult::NotFound, null);
        }

        if ($card->status === CardStatus::Unassigned) {
            return new VerificationOutcome(VerificationDisplay::Unassigned, VerificationResult::CardNotActive, $card);
        }

        if ($card->status !== CardStatus::Active) {
            // blocked, lost, replaced, or pending: the printed or shown credential is no longer good
            return new VerificationOutcome(VerificationDisplay::CardInvalid, VerificationResult::CardNotActive, $card);
        }

        // The account behind the membership must itself be in good standing: a suspended or erased
        // customer must not keep getting benefits just because their membership row still says active.
        $account = User::query()->find($card->membership->customer_id);
        if ($account === null || $account->status === UserStatus::Anonymized) {
            return new VerificationOutcome(VerificationDisplay::Invalid, VerificationResult::InactiveMembership, $card);
        }
        if ($account->status === UserStatus::Suspended) {
            return new VerificationOutcome(VerificationDisplay::Suspended, VerificationResult::InactiveMembership, $card);
        }

        return $this->byMembership($card, $card->membership);
    }

    private function byMembership(MembershipCard $card, Membership $membership): VerificationOutcome
    {
        return match ($membership->effectiveStatus()) {
            MembershipStatus::Expired => new VerificationOutcome(VerificationDisplay::Expired, VerificationResult::Expired, $card),
            MembershipStatus::Suspended => new VerificationOutcome(VerificationDisplay::Suspended, VerificationResult::InactiveMembership, $card),
            MembershipStatus::Active => $membership->isEntitled()
                ? new VerificationOutcome(VerificationDisplay::Active, VerificationResult::Valid, $card)
                : new VerificationOutcome(VerificationDisplay::Invalid, VerificationResult::InactiveMembership, $card), // active but not started
            default => new VerificationOutcome(VerificationDisplay::Invalid, VerificationResult::InactiveMembership, $card), // pending, cancelled
        };
    }
}
