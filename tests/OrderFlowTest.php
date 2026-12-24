<?php
declare(strict_types=1);

namespace Tests;

use App\Services\{OrderException, OrderFlow};
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderFlowTest extends TestCase
{
    public function testParcoursNormal(): void
    {
        self::assertSame('confirmee', OrderFlow::next('confirmer', 'payee', 'producteur'));
        self::assertSame('prete', OrderFlow::next('preparer', 'confirmee', 'producteur'));
        self::assertSame('remise_livreur', OrderFlow::next('remettre', 'prete', 'producteur'));
        self::assertSame('livree', OrderFlow::next('recevoir', 'remise_livreur', 'acheteur'));
        self::assertSame('livree', OrderFlow::next('recevoir', 'remise_livreur', 'admin'));
    }

    /** @return list<array{string,string,string}> */
    public static function interdits(): array
    {
        return [
            ['recevoir', 'remise_livreur', 'producteur'],   // le producteur ne déclenche pas son propre paiement
            ['confirmer', 'payee', 'acheteur'],
            ['confirmer', 'en_attente_paiement', 'producteur'],
            ['confirmer', 'confirmee', 'producteur'],
            ['recevoir', 'payee', 'acheteur'],
            ['remettre', 'litige', 'producteur'],
            ['inconnue', 'payee', 'producteur'],
        ];
    }

    #[DataProvider('interdits')]
    public function testActionsInterdites(string $action, string $status, string $role): void
    {
        $this->expectException(OrderException::class);
        OrderFlow::next($action, $status, $role);
    }

    public function testActionProposee(): void
    {
        self::assertSame('confirmer', OrderFlow::actionFor('payee', 'producteur'));
        self::assertNull(OrderFlow::actionFor('remise_livreur', 'producteur'));
        self::assertNull(OrderFlow::actionFor('litige', 'producteur'));
    }

    public function testRepartitionParProducteur(): void
    {
        $orders = OrderFlow::split([
            ['producteur_id' => 1, 'quantite' => 3, 'prix_unitaire' => 600],
            ['producteur_id' => 2, 'quantite' => 1, 'prix_unitaire' => 455],
            ['producteur_id' => 1, 'quantite' => 1, 'prix_unitaire' => 200],
        ], 1500, 8.0);
        self::assertSame([1, 2], array_keys($orders));
        self::assertSame([2000, 1500, 160, 1840], [$orders[1]['sous_total'], $orders[1]['frais'], $orders[1]['commission'], $orders[1]['net']]);
        self::assertSame([455, 0, 36, 419], [$orders[2]['sous_total'], $orders[2]['frais'], $orders[2]['commission'], $orders[2]['net']]);
    }

    public function testDelaiDeLitige(): void
    {
        self::assertTrue(OrderFlow::canDispute('payee', null, false));
        self::assertTrue(OrderFlow::canDispute('livree', date('Y-m-d H:i:s', strtotime('-6 days')), false));
        self::assertFalse(OrderFlow::canDispute('livree', date('Y-m-d H:i:s', strtotime('-8 days')), false));
        self::assertFalse(OrderFlow::canDispute('livree', date('Y-m-d H:i:s'), true));
        self::assertFalse(OrderFlow::canDispute('litige', null, false));
        self::assertFalse(OrderFlow::canDispute('en_attente_paiement', null, false));
    }

    public function testJoursDeLivraison(): void
    {
        self::assertSame(['2026-12-31', '2027-01-01'], OrderFlow::deliveryDays(['2026-12-01'], 2, '2026-12-30'));
        self::assertSame(['2027-01-05'], OrderFlow::deliveryDays(['2026-12-01', '2027-01-05'], 1, '2026-12-30'));
    }
}
