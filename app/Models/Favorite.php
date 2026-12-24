<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Favorite
{
    /** @return array<int,true> identifiants des produits favoris, en clés */
    public static function ids(int $userId): array
    {
        $rows = Database::fetchAll('SELECT produit_id FROM favoris WHERE utilisateur_id = :u', ['u' => $userId]);
        return array_fill_keys(array_map('intval', array_column($rows, 'produit_id')), true);
    }

    public static function add(int $userId, int $productId): void
    {
        Database::execute('INSERT IGNORE INTO favoris (utilisateur_id, produit_id) VALUES (:u, :p)', ['u' => $userId, 'p' => $productId]);
    }

    public static function remove(int $userId, int $productId): void
    {
        Database::execute('DELETE FROM favoris WHERE utilisateur_id = :u AND produit_id = :p', ['u' => $userId, 'p' => $productId]);
    }
}
