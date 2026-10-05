<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Membership\Support\Term;
use App\Shared\Http\Problems\ProblemException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MembershipTermTest extends TestCase
{
    /** @return array<string, array{string, int, string}> */
    public static function ends(): array
    {
        return [
            'one month' => ['2026-03-15 10:00:00', 1, '2026-04-15 10:00:00'],
            'six months' => ['2026-03-15 10:00:00', 6, '2026-09-15 10:00:00'],
            'one year' => ['2026-03-15 10:00:00', 12, '2027-03-15 10:00:00'],
            'eighteen months (not a preset)' => ['2026-03-15 10:00:00', 18, '2027-09-15 10:00:00'],
            'three years' => ['2026-03-15 10:00:00', 36, '2029-03-15 10:00:00'],
            '31 Jan + 1 month stops at month end' => ['2027-01-31 09:00:00', 1, '2027-02-28 09:00:00'],
            '31 Jan + 1 month in a leap year' => ['2028-01-31 09:00:00', 1, '2028-02-29 09:00:00'],
            '31 Aug + 6 months, non-leap' => ['2026-08-31 00:00:00', 6, '2027-02-28 00:00:00'],
            '31 Aug + 6 months, leap year' => ['2027-08-31 00:00:00', 6, '2028-02-29 00:00:00'],
            '29 Feb + 12 months' => ['2028-02-29 12:00:00', 12, '2029-02-28 12:00:00'],
            '30 Apr + 6 months' => ['2026-04-30 12:00:00', 6, '2026-10-30 12:00:00'],
            'across new year' => ['2026-12-31 23:59:59', 1, '2027-01-31 23:59:59'],
        ];
    }

    #[DataProvider('ends')]
    public function test_end_date_adds_whole_months_without_overflow(string $start, int $months, string $expected): void
    {
        $end = Term::end(Carbon::parse($start, 'UTC'), $months);

        $this->assertSame($expected, $end->format('Y-m-d H:i:s'));
        $this->assertTrue($end->greaterThan(Carbon::parse($start, 'UTC')), 'an end date is always after its start');
    }

    public function test_the_start_instant_is_not_modified(): void
    {
        $start = Carbon::parse('2026-03-15 10:00:00', 'UTC');

        Term::end($start, 12);

        $this->assertSame('2026-03-15 10:00:00', $start->format('Y-m-d H:i:s'));
    }

    /** @return array<string, array{int}> */
    public static function badDurations(): array
    {
        return ['zero' => [0], 'negative' => [-6], 'beyond ten years' => [121], 'absurd' => [1200]];
    }

    #[DataProvider('badDurations')]
    public function test_invalid_durations_are_refused(int $months): void
    {
        $this->expectException(InvalidArgumentException::class);

        Term::end(Carbon::parse('2026-03-15', 'UTC'), $months);
    }

    #[DataProvider('badDurations')]
    public function test_guard_turns_a_bad_plan_into_a_clear_conflict(int $months): void
    {
        try {
            Term::guard($months);
            $this->fail('expected a refusal');
        } catch (ProblemException $e) {
            $this->assertSame(409, $e->status);
            $this->assertSame('plan_misconfigured', $e->problemCode);
        }

        Term::guard(1);
        Term::guard(Term::MAX_MONTHS);
        $this->addToAssertionCount(1);
    }

    public function test_a_term_includes_its_start_and_excludes_its_end(): void
    {
        $start = Carbon::parse('2026-03-15 10:00:00', 'UTC');
        $end = Carbon::parse('2026-09-15 10:00:00', 'UTC');

        $this->assertFalse(Term::covers($start, $end, $start->copy()->subSecond()), 'one second before the start');
        $this->assertTrue(Term::covers($start, $end, $start), 'the start instant is covered');
        $this->assertTrue(Term::covers($start, $end, $end->copy()->subSecond()), 'the last second is covered');
        $this->assertFalse(Term::covers($start, $end, $end), 'the end instant is over');
        $this->assertFalse(Term::covers($start, $end, $end->copy()->addSecond()));
    }
}
