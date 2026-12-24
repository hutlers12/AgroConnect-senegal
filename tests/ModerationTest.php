<?php
declare(strict_types=1);

namespace Tests;

use App\Services\{ModerationException, ProducerModerationService as S};
use PHPUnit\Framework\TestCase;

final class ModerationTest extends TestCase
{
    /** @dataProvider validValidations */
    public function testValidateFromAnyNonValidatedStatus(string $from): void
    {
        $this->assertSame('valide', S::resolve('valider', $from, null));
    }

    public static function validValidations(): array
    {
        return [['en_attente'], ['refuse'], ['suspendu']];
    }

    public function testCannotValidateAnAlreadyValidatedProducer(): void
    {
        $this->expectException(ModerationException::class);
        S::resolve('valider', 'valide', null);
    }

    public function testRefusalNeedsAMotifAndOnlyApplicableToPending(): void
    {
        $this->assertSame('refuse', S::resolve('refuser', 'en_attente', 'Pièces manquantes'));

        foreach ([null, '', '  ', 'ab'] as $motif) {
            try {
                S::resolve('refuser', 'en_attente', $motif);
                $this->fail('Un motif trop court doit être refusé');
            } catch (ModerationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->expectException(ModerationException::class);
        S::resolve('refuser', 'valide', 'Motif valable');
    }

    public function testSuspensionNeedsAMotifAndAValidatedProducer(): void
    {
        $this->assertSame('suspendu', S::resolve('suspendre', 'valide', 'Plaintes de qualité'));

        $this->expectException(ModerationException::class);
        S::resolve('suspendre', 'en_attente', 'Motif valable');
    }

    public function testUnknownActionIsRejected(): void
    {
        $this->expectException(ModerationException::class);
        S::resolve('supprimer', 'valide', 'x');
    }
}
