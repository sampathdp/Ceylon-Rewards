<?php

declare(strict_types=1);

namespace App\Modules\Corporate\Services;

use Illuminate\Support\Carbon;

/** Weekdays count as 24-hour working days; public holidays are not configured. */
final class WorkingHours
{
    public static function between(Carbon $start, Carbon $end): float
    {
        if ($end->lte($start)) {
            return 0.0;
        }
        $cursor = $start->copy();
        $seconds = 0;
        while ($cursor->lt($end)) {
            $next = $cursor->copy()->startOfDay()->addDay();
            if ($next->gt($end)) {
                $next = $end->copy();
            }
            if (! $cursor->isWeekend()) {
                $seconds += $next->timestamp - $cursor->timestamp;
            }
            $cursor = $next;
        }

        return round($seconds / 3600, 2);
    }
}
