<?php

declare(strict_types=1);

namespace App\Modules\Verification\Support;

use App\Modules\Cards\Models\MembershipCard;
use App\Modules\Verification\Enums\VerificationDisplay;
use App\Modules\Verification\Enums\VerificationResult;

/** The decision for one presented credential. The card is only set when the credential matched a stored card. */
final class VerificationOutcome
{
    public function __construct(
        public readonly VerificationDisplay $display,
        public readonly VerificationResult $result,
        public readonly ?MembershipCard $card,
    ) {}

    /** The card (with its membership) is only ever shown to the caller when the verdict is ACTIVE. */
    public function showsMember(): bool
    {
        return $this->display->isValid() && $this->card !== null;
    }
}
