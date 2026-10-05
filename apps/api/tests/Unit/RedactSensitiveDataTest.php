<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\Logging\RedactSensitiveData;
use DateTimeImmutable;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

class RedactSensitiveDataTest extends TestCase
{
    /** @param array<string, mixed> $context @return array<string, mixed> */
    private function redact(array $context, array $extra = []): array
    {
        $record = new LogRecord(new DateTimeImmutable, 'test', Level::Info, 'message', $context, $extra);

        return (new RedactSensitiveData)($record)->context;
    }

    public function test_secrets_and_personal_data_are_masked_at_any_depth(): void
    {
        $out = $this->redact([
            'password' => 'hunter2',
            'password_confirmation' => 'hunter2',
            'current_password' => 'x',
            'api_token' => 'abc',
            'access_token' => 'abc',
            'Authorization' => 'Bearer abc',
            'cookie' => 'a=b',
            'qr' => 'RAW-QR-SECRET',
            'qr_token' => 'RAW-QR-SECRET',
            'credential' => 'x',
            'card_number' => '4000123412341234',
            'email' => 'person@example.test',
            'customer_email' => 'person@example.test',
            'phone' => '+94771234567',
            'date_of_birth' => '1990-01-01',
            'client_ip' => '203.0.113.9',
            'ip' => '203.0.113.9',
            'mfa_secret' => 'x',
            'nested' => ['deep' => ['password' => 'x', 'status' => 'ok']],
        ]);

        foreach ($out as $key => $value) {
            if ($key === 'nested') {
                continue;
            }
            $this->assertSame(RedactSensitiveData::MASK, $value, "{$key} must be masked");
        }
        $this->assertSame(RedactSensitiveData::MASK, $out['nested']['deep']['password']);
        $this->assertSame('ok', $out['nested']['deep']['status']);
        $this->assertStringNotContainsString('hunter2', json_encode($out));
        $this->assertStringNotContainsString('RAW-QR-SECRET', json_encode($out));
    }

    public function test_ordinary_diagnostic_fields_are_kept(): void
    {
        $context = [
            'request_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'route' => 'admin.partners.index',
            'status' => 200,
            'duration_ms' => 12,
            'description' => 'a description is not an IP',
            'ip_hash' => 'abc123',
            'actor_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'membership_id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV',
            'exception' => 'RuntimeException',
        ];

        $this->assertSame($context, $this->redact($context));
    }

    public function test_extra_fields_are_redacted_too(): void
    {
        $record = new LogRecord(new DateTimeImmutable, 'test', Level::Info, 'message', [], ['token' => 'abc', 'host' => 'api']);

        $extra = (new RedactSensitiveData)($record)->extra;

        $this->assertSame(RedactSensitiveData::MASK, $extra['token']);
        $this->assertSame('api', $extra['host']);
    }
}
