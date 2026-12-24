<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Phone;
use PHPUnit\Framework\TestCase;

final class PhoneTest extends TestCase
{
    /** @dataProvider validNumbers */
    public function testNormalizeAcceptsSenegaleseFormats(string $input): void
    {
        $this->assertSame('771234567', Phone::normalize($input));
    }

    public static function validNumbers(): array
    {
        return [
            ['771234567'], ['77 123 45 67'], ['77-123-45-67'], ['(77) 123.45.67'],
            ['+221771234567'], ['+221 77 123 45 67'], ['00221771234567'], ['221771234567'], ['  771234567  '],
        ];
    }

    /** @dataProvider invalidNumbers */
    public function testNormalizeRejectsInvalidNumbers(string $input): void
    {
        $this->assertNull(Phone::normalize($input));
    }

    public static function invalidNumbers(): array
    {
        return [[''], ['abc'], ['77123'], ['791234567'], ['12345678'], ['+22177123456'], ['+33771234567'], ['7712345678']];
    }

    public function testAllMobilePrefixesAreAccepted(): void
    {
        foreach (['70', '75', '76', '77', '78'] as $prefix) {
            $this->assertSame($prefix . '1234567', Phone::normalize($prefix . '1234567'));
        }
    }

    public function testFormatAndInternational(): void
    {
        $this->assertSame('77 123 45 67', Phone::format('771234567'));
        $this->assertSame('+221771234567', Phone::international('771234567'));
    }
}
