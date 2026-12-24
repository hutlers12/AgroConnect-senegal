<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Panier validé et payé en une fois ; il contient une commande par producteur. */
final class Checkout
{
    public static function create(int $userId, array $d, int $subtotal, int $fee, int $minutes): int
    {
        Database::execute(
            'INSERT INTO checkouts (acheteur_id, zone_id, creneau_id, date_livraison, adresse, sous_total, frais_livraison, total, expire_le)
             VALUES (:u, :z, :c, :d, :a, :s, :f, :t, NOW() + INTERVAL ' . max(1, $minutes) . ' MINUTE)',
            ['u' => $userId, 'z' => $d['zone']['id'], 'c' => $d['creneau_id'], 'd' => $d['date_livraison'], 'a' => $d['adresse'],
             's' => $subtotal, 'f' => $fee, 't' => $subtotal + $fee]
        );
        return Database::lastId();
    }

    public static function lock(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM checkouts WHERE id = :id FOR UPDATE', ['id' => $id]);
    }

    public static function findForBuyer(int $id, int $userId): ?array
    {
        return Database::fetchOne(
            'SELECT k.*, z.nom AS zone, s.libelle AS creneau, p.operateur, p.telephone_paiement, p.fournisseur
             FROM checkouts k JOIN zones_livraison z ON z.id = k.zone_id JOIN creneaux_livraison s ON s.id = k.creneau_id
             JOIN paiements p ON p.checkout_id = k.id
             WHERE k.id = :id AND k.acheteur_id = :u ORDER BY p.id DESC LIMIT 1',
            ['id' => $id, 'u' => $userId]
        );
    }

    /** @return list<int> */
    public static function pendingIds(int $userId): array
    {
        return self::ids("SELECT id FROM checkouts WHERE acheteur_id = :u AND statut = 'en_attente_paiement' ORDER BY id", ['u' => $userId]);
    }

    /** @return list<int> */
    public static function expiredIds(): array
    {
        return self::ids("SELECT id FROM checkouts WHERE statut = 'en_attente_paiement' AND expire_le < NOW() ORDER BY id LIMIT 50");
    }

    public static function lastAddress(int $userId): string
    {
        return (string) (Database::fetchOne("SELECT adresse FROM checkouts WHERE acheteur_id = :u AND statut = 'paye' ORDER BY id DESC LIMIT 1", ['u' => $userId])['adresse'] ?? '');
    }

    public static function reserve(int $id, int $productId, int $quantity): void
    {
        Database::execute(
            'INSERT INTO reservations_stock (checkout_id, produit_id, quantite, expire_le) SELECT id, :p, :q, expire_le FROM checkouts WHERE id = :id',
            ['p' => $productId, 'q' => $quantity, 'id' => $id]
        );
        Database::execute('UPDATE produits SET quantite_reservee = quantite_reservee + :q WHERE id = :p', ['q' => $quantity, 'p' => $productId]);
    }

    /** @return list<array<string,mixed>> réservations encore actives, dans l'ordre des produits */
    public static function reservations(int $id): array
    {
        return Database::fetchAll("SELECT produit_id, quantite FROM reservations_stock WHERE checkout_id = :id AND statut = 'active' ORDER BY produit_id", ['id' => $id]);
    }

    public static function sell(int $productId, int $quantity): void
    {
        Database::execute(
            'UPDATE produits SET quantite_reservee = quantite_reservee - :q1, quantite_disponible = quantite_disponible - :q2 WHERE id = :p',
            ['q1' => $quantity, 'q2' => $quantity, 'p' => $productId]
        );
    }

    public static function release(int $productId, int $quantity): void
    {
        Database::execute('UPDATE produits SET quantite_reservee = quantite_reservee - :q WHERE id = :p', ['q' => $quantity, 'p' => $productId]);
    }

    public static function finish(int $id, string $status, string $reservation, string $payment): void
    {
        Database::execute('UPDATE checkouts SET statut = :s WHERE id = :id', ['s' => $status, 'id' => $id]);
        Database::execute("UPDATE reservations_stock SET statut = :s WHERE checkout_id = :id AND statut = 'active'", ['s' => $reservation, 'id' => $id]);
        Database::execute("UPDATE paiements SET statut = :s WHERE checkout_id = :id AND statut IN ('initie', 'en_attente')", ['s' => $payment, 'id' => $id]);
    }

    /** @return list<int> */
    private static function ids(string $sql, array $params = []): array
    {
        return array_map('intval', array_column(Database::fetchAll($sql, $params), 'id'));
    }
}
