<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Agreements\Enums\AgreementStatus;
use App\Modules\Cards\Enums\CardStatus;
use App\Modules\Communication\Enums\ContactMessageStatus;
use App\Modules\Communication\Enums\NotificationStatus;
use App\Modules\Content\Enums\PageStatus;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Membership\Enums\MembershipStatus;
use App\Modules\Partners\Enums\LocationStatus;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Shared\Enums\LifecycleStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * docs/database/STATUS-TRANSITIONS.md is the written contract; the enums are the
 * implementation. This test fails if they drift apart.
 */
class StatusTransitionsTest extends TestCase
{
    /** @return array<string, array{class-string}> */
    public static function enums(): array
    {
        return [
            'MembershipStatus' => [MembershipStatus::class],
            'CardStatus' => [CardStatus::class],
            'PartnerStatus' => [PartnerStatus::class],
            'LocationStatus' => [LocationStatus::class],
            'AgreementStatus' => [AgreementStatus::class],
            'LifecycleStatus' => [LifecycleStatus::class],
            'UserStatus' => [UserStatus::class],
            'PageStatus' => [PageStatus::class],
            'ContactMessageStatus' => [ContactMessageStatus::class],
            'NotificationStatus' => [NotificationStatus::class],
        ];
    }

    /** @param  class-string  $enum */
    #[DataProvider('enums')]
    public function test_enum_matches_the_documented_transition_table(string $enum): void
    {
        $doc = str_replace("\r\n", "\n", (string) file_get_contents(__DIR__.'/../../../../docs/database/STATUS-TRANSITIONS.md'));
        $name = substr($enum, (int) strrpos($enum, '\\') + 1);

        $this->assertMatchesRegularExpression('/^### '.$name.'$/m', $doc, "{$name} is not documented");
        $section = explode('### ', explode("### {$name}\n", $doc)[1] ?? '')[0];

        $documented = [];
        foreach (explode("\n", $section) as $line) {
            if (preg_match('/^- `([a-z_]+)` → (.+)$/', $line, $m)) {
                $documented[$m[1]] = $m[2] === '*(terminal)*' ? [] : array_map(static fn ($v) => trim($v, '` '), explode(',', $m[2]));
            }
        }

        $actual = [];
        foreach ($enum::cases() as $case) {
            $actual[$case->value] = array_map(static fn ($c) => $c->value, $case->allowedTransitions());
        }

        ksort($documented);
        ksort($actual);
        foreach ($actual as &$targets) {
            sort($targets);
        }
        foreach ($documented as &$targets) {
            sort($targets);
        }

        $this->assertSame($actual, $documented, "{$name} differs from STATUS-TRANSITIONS.md");
    }

    public function test_terminal_states_and_self_transitions(): void
    {
        $this->assertTrue(MembershipStatus::Cancelled->isTerminal());
        $this->assertTrue(CardStatus::Replaced->isTerminal());
        $this->assertTrue(AgreementStatus::Terminated->isTerminal());
        $this->assertTrue(LifecycleStatus::Expired->isTerminal());
        $this->assertFalse(MembershipStatus::Suspended->isTerminal());

        foreach (self::enums() as [$enum]) {
            foreach ($enum::cases() as $case) {
                $this->assertFalse($case->canTransitionTo($case), "{$enum}::{$case->name} must not transition to itself");
            }
        }
    }

    public function test_the_examples_from_the_business_rules(): void
    {
        $this->assertTrue(MembershipStatus::Active->canTransitionTo(MembershipStatus::Suspended));
        $this->assertTrue(MembershipStatus::Expired->canTransitionTo(MembershipStatus::Active), 'renewal after lapse');
        $this->assertFalse(MembershipStatus::Cancelled->canTransitionTo(MembershipStatus::Active));
        $this->assertTrue(CardStatus::Lost->canTransitionTo(CardStatus::Replaced));
        $this->assertFalse(CardStatus::Lost->canTransitionTo(CardStatus::Active), 'a lost card is never reactivated');
        $this->assertFalse(AgreementStatus::Expired->canTransitionTo(AgreementStatus::Active), 'renew with a new agreement');
    }
}
