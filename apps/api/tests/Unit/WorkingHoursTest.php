<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Corporate\Services\WorkingHours;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkingHoursTest extends TestCase
{
    public function test_weekends_do_not_count_toward_approval_sla(): void
    {
        $friday = Carbon::parse('2026-12-11 23:00:00', 'UTC');
        $monday = Carbon::parse('2026-12-14 01:00:00', 'UTC');

        $this->assertSame(2.0, WorkingHours::between($friday, $monday));
        $this->assertSame(0.0, WorkingHours::between($monday, $friday));
    }
}
