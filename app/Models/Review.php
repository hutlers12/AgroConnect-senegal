<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Review
{
    public static function find(int $orderId): ?array
    {
        return Database::fetchOne('SELECT note, commentaire, cree_le FROM avis WHERE commande_id = :c', ['c' => $orderId]);
    }

    public static function create(array $order, int $note, ?string $comment): void
    {
        Database::execute(
            'INSERT INTO avis (commande_id, acheteur_id, producteur_id, note, commentaire) VALUES (:c, :a, :p, :n, :t)',
            ['c' => $order['id'], 'a' => $order['acheteur_id'], 'p' => $order['producteur_id'], 'n' => $note, 't' => $comment]
        );
    }
}
