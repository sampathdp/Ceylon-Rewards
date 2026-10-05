<?php

declare(strict_types=1);

namespace App\Modules\Membership\Support;

use App\Shared\Http\Problems\ProblemException;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * The one place a membership's end date is calculated. A plan's duration is a whole
 * number of months stored on the plan (6, 12, 18, 24 ... nothing is hardcoded), and a
 * term is `[start, end)`: the member is covered from `start` up to, but not including,
 * `end`. At exactly `end` the membership is over.
 *
 * Months are added without overflow, so a term that starts on the 31st ends on the
 * last day of a shorter month (31 Aug + 6 months = 28 Feb, or 29 Feb in a leap year)
 * instead of spilling into the next one.
 */
final class Term
{
    /** Upper bound that keeps a mistyped plan (e.g. 1200 months) from granting a lifetime. */
    public const MAX_MONTHS = 120;

    /** Whether a plan duration is usable. Plans are admin data, so a bad value must be a clear refusal, not a crash. */
    public static function guard(int $months): void
    {
        if ($months < 1 || $months > self::MAX_MONTHS) {
            throw ProblemException::conflict('plan_misconfigured', 'This membership plan has an invalid duration. Please contact an administrator.');
        }
    }

    public static function end(CarbonInterface $start, int $months): Carbon
    {
        if ($months < 1 || $months > self::MAX_MONTHS) {
            throw new InvalidArgumentException('A membership term must be between 1 and '.self::MAX_MONTHS." months, {$months} given.");
        }

        return Carbon::instance($start)->addMonthsNoOverflow($months);
    }

    /** Whether `$moment` falls inside the term: start inclusive, end exclusive. */
    public static function covers(CarbonInterface $start, CarbonInterface $end, CarbonInterface $moment): bool
    {
        return $moment->greaterThanOrEqualTo($start) && $moment->lessThan($end);
    }
}
