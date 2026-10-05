<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Cards\Support\CardCredentials;
use App\Modules\Membership\Support\MembershipNumber;
use PHPUnit\Framework\TestCase;

class CardCredentialsTest extends TestCase
{
    public function test_token_is_128_bit_random_hex_and_only_its_hash_is_derived(): void
    {
        $a = CardCredentials::generate();
        $b = CardCredentials::generate();

        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $a['token']);
        $this->assertNotSame($a['token'], $b['token']);
        $this->assertSame(hash('sha256', $a['token']), $a['hash']);
        $this->assertSame(CardCredentials::hash($a['token']), $a['hash']);
        $this->assertSame(substr($a['token'], -4), $a['hint']);
        $this->assertStringNotContainsString($a['token'], $a['hash']);
    }

    public function test_token_contains_no_identifying_input(): void
    {
        // generate() takes no arguments by design; nothing about a person can reach the token.
        $this->assertSame(0, (new \ReflectionMethod(CardCredentials::class, 'generate'))->getNumberOfParameters());
    }

    public function test_card_numbers_are_16_digits_with_a_valid_luhn_check_and_reserved_prefix(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $number = CardCredentials::generateCardNumber();
            $this->assertMatchesRegularExpression('/^99\d{14}$/', $number);
            $this->assertTrue(CardCredentials::isValidCardNumber($number));
        }
    }

    public function test_luhn_validation_rejects_typos_and_bad_shapes(): void
    {
        $good = CardCredentials::generateCardNumber();
        $typo = substr($good, 0, 5).(((int) $good[5] + 1) % 10).substr($good, 6);

        $this->assertFalse(CardCredentials::isValidCardNumber($typo));
        $this->assertFalse(CardCredentials::isValidCardNumber('123'));
        $this->assertFalse(CardCredentials::isValidCardNumber('99000000000000ab'));
    }

    public function test_membership_numbers_are_readable_and_unambiguous(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $this->assertMatchesRegularExpression('/^CRM-[0-9A-HJKMNP-TV-Z]{8}$/', MembershipNumber::generate());
        }
    }
}
