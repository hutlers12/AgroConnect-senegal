<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Cart
{
    public static function count(int $userId): int
    {
        return (int) Database::fetchOne('SELECT COUNT(*) AS n FROM panier_lignes WHERE utilisateur_id = :u', ['u' => $userId])['n'];
    }

    public static function quantity(int $userId, int $productId): int
    {
        return (int) (Database::fetchOne(
            'SELECT quantite FROM panier_lignes WHERE utilisateur_id = :u AND produit_id = :p',
            ['u' => $userId, 'p' => $productId]
        )['quantite'] ?? 0);
    }

    public static function set(int $userId, int $productId, int $quantity): void
    {
        Database::execute(
            'INSERT INTO panier_lignes (utilisateur_id, produit_id, quantite) VALUES (:u, :p, :q1) ON DUPLICATE KEY UPDATE quantite = :q2',
            ['u' => $userId, 'p' => $productId, 'q1' => $quantity, 'q2' => $quantity]
        );
    }

    public static function remove(int $userId, int $productId): void
    {
        Database::execute('DELETE FROM panier_lignes WHERE utilisateur_id = :u AND produit_id = :p', ['u' => $userId, 'p' => $productId]);
    }
}
