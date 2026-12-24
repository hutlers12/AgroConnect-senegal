<?php
declare(strict_types=1);

namespace Tests;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testRequiredAndTrim(): void
    {
        $v = Validator::make(['nom' => '   '], ['nom' => 'required'], ['nom' => 'Le nom']);
        $this->assertTrue($v->fails());
        $this->assertSame('Le nom est obligatoire.', $v->errors()['nom']);
    }

    public function testPhoneIsNormalized(): void
    {
        $v = Validator::make(['tel' => '+221 77 123 45 67'], ['tel' => 'required|phone']);
        $this->assertFalse($v->fails());
        $this->assertSame('771234567', $v->validated()['tel']);
    }

    public function testInvalidPhone(): void
    {
        $v = Validator::make(['tel' => '12345'], ['tel' => 'required|phone']);
        $this->assertTrue($v->fails());
    }

    public function testMinLengthCountsCharacters(): void
    {
        $this->assertTrue(Validator::make(['p' => 'abc'], ['p' => 'min:8|raw'])->fails());
        $this->assertFalse(Validator::make(['p' => 'abcdefgh'], ['p' => 'min:8|raw'])->fails());
    }

    public function testRawKeepsPasswordSpaces(): void
    {
        $v = Validator::make(['p' => ' secret '], ['p' => 'required|raw']);
        $this->assertSame(' secret ', $v->validated()['p']);
    }

    public function testSameAndIn(): void
    {
        $this->assertTrue(Validator::make(['a' => 'x', 'b' => 'y'], ['b' => 'same:a'])->fails());
        $this->assertFalse(Validator::make(['a' => 'x', 'b' => 'x'], ['b' => 'same:a'])->fails());
        $this->assertTrue(Validator::make(['r' => 'admin2'], ['r' => 'in:acheteur,producteur'])->fails());
    }

    public function testIntAndBetweenCastValue(): void
    {
        $v = Validator::make(['n' => '4'], ['n' => 'required|int|between:1,5']);
        $this->assertFalse($v->fails());
        $this->assertSame(4, $v->validated()['n']);
        $this->assertTrue(Validator::make(['n' => '9'], ['n' => 'int|between:1,5'])->fails());
        $this->assertTrue(Validator::make(['n' => '2.5'], ['n' => 'int'])->fails());
    }

    public function testOptionalEmptyFieldIsNull(): void
    {
        $v = Validator::make(['village' => ''], ['village' => 'max:80']);
        $this->assertFalse($v->fails());
        $this->assertNull($v->validated()['village']);
    }

    public function testMaxBytesCountsBytesNotCharacters(): void
    {
        // 40 caractères accentués = 80 octets > 72
        $this->assertTrue(Validator::make(['p' => str_repeat('é', 40)], ['p' => 'maxbytes:72|raw'])->fails());
        $this->assertFalse(Validator::make(['p' => str_repeat('a', 72)], ['p' => 'maxbytes:72|raw'])->fails());
    }

    public function testArrayInputIsRejectedNotConverted(): void
    {
        $v = Validator::make(['nom' => ['x']], ['nom' => 'required|min:2'], ['nom' => 'Le nom']);
        $this->assertTrue($v->fails());
        $this->assertSame("Le nom n'est pas valide.", $v->errors()['nom']);
    }
}
