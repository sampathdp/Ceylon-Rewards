<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Access\Services\Totp;
use PHPUnit\Framework\TestCase;

class TotpTest extends TestCase
{
    public function test_rfc_6238_sha1_vector_truncated_to_six_digits(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'; // RFC 6238 shared test key
        $this->assertSame('287082', Totp::at($secret, 1));
        $this->assertTrue(Totp::verify($secret, '287082', 59));
        $this->assertFalse(Totp::verify($secret, '287083', 59));
    }

    public function test_generated_secret_is_random_and_standard_base32(): void
    {
        $first = Totp::secret();
        $second = Totp::secret();
        $this->assertMatchesRegularExpression('/^[A-Z2-7]{32}$/', $first);
        $this->assertNotSame($first, $second);
    }
}
