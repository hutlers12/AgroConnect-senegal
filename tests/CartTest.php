<?php
declare(strict_types=1);

namespace Tests;

use App\Models\{Order, Product};
use App\Services\CartService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CartTest extends TestCase
{
    private static function line(int $qty, int $price, int $available, int $visible = 1): array
    {
        return ['quantite' => $qty, 'prix_unitaire' => $price, 'disponible' => $available, 'visible' => $visible];
    }

    public function testTotal(): void
    {
        self::assertSame(['subtotal' => 7200, 'blocked' => false], CartService::totals([self::line(10, 600, 350), self::line(1, 1200, 60)]));
    }

    public function testLigneIndisponibleNonComptee(): void
    {
        self::assertSame(['subtotal' => 600, 'blocked' => true], CartService::totals([self::line(1, 600, 5), self::line(9, 100, 5)]));
        self::assertSame(['subtotal' => 0, 'blocked' => true], CartService::totals([self::line(1, 600, 5, 0)]));
    }

    #[DataProvider('discounts')]
    public function testReduction(?int $old, int $price, int $expected): void
    {
        self::assertSame($expected, Product::discount(['prix_barre' => $old, 'prix_unitaire' => $price]));
    }

    public static function discounts(): array
    {
        return [[750, 600, 20], [null, 600, 0], [600, 600, 0], [500, 600, 0]];
    }

    public function testReference(): void
    {
        self::assertSame('AGC-0042', Order::reference(42));
    }
}
