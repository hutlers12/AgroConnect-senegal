<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Models\{Cart, Product};

/** Panier : la quantité ne dépasse jamais le stock disponible (RG3). */
final class CartService
{
    /** Ajoute au panier. @return array{product: array<string,mixed>, quantity: int, limited: bool} */
    public function add(int $userId, int $productId, int $quantity): array
    {
        return $this->put($userId, $productId, Cart::quantity($userId, $productId) + max(1, $quantity));
    }

    /** Remplace la quantité ; 0 retire le produit. */
    public function change(int $userId, int $productId, int $quantity): bool
    {
        if ($quantity < 1) {
            Cart::remove($userId, $productId);
            return false;
        }
        return $this->put($userId, $productId, $quantity)['limited'];
    }

    /**
     * @param list<array<string,mixed>> $lines voir Product::inCartOf
     * @return array{subtotal:int, blocked:bool} blocked : une ligne n'est plus disponible en quantité suffisante
     */
    public static function totals(array $lines): array
    {
        $subtotal = 0;
        $blocked = false;
        foreach ($lines as $l) {
            if (!$l['visible'] || (int) $l['quantite'] > (int) $l['disponible']) {
                $blocked = true;
                continue;
            }
            $subtotal += (int) $l['quantite'] * (int) $l['prix_unitaire'];
        }
        return ['subtotal' => $subtotal, 'blocked' => $blocked];
    }

    private function put(int $userId, int $productId, int $wanted): array
    {
        $product = Product::findVisible($productId) ?? throw new HttpException(404);
        $available = (int) $product['quantite_disponible'] - (int) $product['quantite_reservee'];
        $quantity = min($wanted, $available);
        Cart::set($userId, $productId, $quantity);
        return ['product' => $product, 'quantity' => $quantity, 'limited' => $quantity < $wanted];
    }
}
