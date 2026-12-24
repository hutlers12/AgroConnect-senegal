<?php
declare(strict_types=1);

namespace Tests;

use App\Core\PasswordPolicy;
use PHPUnit\Framework\TestCase;

final class PasswordPolicyTest extends TestCase
{
    public function testAcceptsNormalPassword(): void
    {
        $this->assertNull(PasswordPolicy::check('Baobab2026', '771234567'));
        $this->assertNull(PasswordPolicy::check('mangue et oignon', '771234567'));
    }

    public function testRejectsPasswordContainingThePhoneNumber(): void
    {
        $this->assertNotNull(PasswordPolicy::check('771234567', '771234567'));
        $this->assertNotNull(PasswordPolicy::check('77 123 45 67 abc', '771234567'));
        $this->assertNotNull(PasswordPolicy::check('abc771234567', '771234567'));
    }

    public function testRejectsRepetitiveAndCommonPasswords(): void
    {
        $this->assertNotNull(PasswordPolicy::check('aaaaaaaa', '771234567'));
        $this->assertNotNull(PasswordPolicy::check('abababab', '771234567'));
        $this->assertNotNull(PasswordPolicy::check('12345678', '771234567'));
        $this->assertNotNull(PasswordPolicy::check('PASSWORD', '771234567'));
    }
}
