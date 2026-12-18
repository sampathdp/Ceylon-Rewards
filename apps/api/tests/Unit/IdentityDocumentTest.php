<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Modules\Identity\Support\IdentityDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IdentityDocumentTest extends TestCase
{
    /** @return array<string, array{string, bool}> */
    public static function nics(): array
    {
        return [
            'old male' => ['901234567V', true],
            'old female' => ['905234567X', true],
            'new male' => ['199012345678', true],
            'new female' => ['199052345678', true],
            'short' => ['90123456V', false],
            'bad day old' => ['909994567V', false],
            'bad day new' => ['199099945678', false],
            'year too early' => ['189012345678', false],
            'letters' => ['ABCDEFGHIJKL', false],
            'empty' => ['', false],
        ];
    }

    #[DataProvider('nics')]
    public function test_nic(string $nic, bool $valid): void
    {
        $this->assertSame($valid, IdentityDocument::validNic($nic));
    }

    public function test_passport(): void
    {
        $this->assertTrue(IdentityDocument::validPassport('N1234567'));
        $this->assertFalse(IdentityDocument::validPassport('ABCDEFGH'));
        $this->assertFalse(IdentityDocument::validPassport('A12'));
    }
}
