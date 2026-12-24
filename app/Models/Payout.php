<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Argent à reverser aux producteurs : une ligne par commande livrée (RG5). */
final class Payout
{
    /** Une commande en litige attend la décision de l'administrateur. */
    private const DUE = "r.statut = 'a_reverser' AND o.statut = 'livree'";

    public static function open(array $order): void
    {
        Database::execute(
            'INSERT INTO reversements (producteur_id, commande_id, montant) SELECT :p, :c, :m FROM (SELECT 1 AS x) t
             WHERE NOT EXISTS (SELECT 1 FROM reversements r WHERE r.commande_id = :c2)',
            ['p' => $order['producteur_id'], 'c' => $order['id'], 'm' => $order['net_producteur'], 'c2' => $order['id']]
        );
    }

    public static function isPaid(int $orderId): bool
    {
        return Database::fetchOne("SELECT 1 AS x FROM reversements WHERE commande_id = :c AND statut = 'reverse'", ['c' => $orderId]) !== null;
    }

    public static function cancel(int $orderId): void
    {
        Database::execute("UPDATE reversements SET statut = 'annule' WHERE commande_id = :c AND statut = 'a_reverser'", ['c' => $orderId]);
    }

    /** @return list<array<string,mixed>> */
    public static function lockDue(int $producerId): array
    {
        return Database::fetchAll(
            'SELECT r.id, r.montant, pr.utilisateur_id FROM reversements r JOIN commandes o ON o.id = r.commande_id JOIN producteurs pr ON pr.id = r.producteur_id
             WHERE r.producteur_id = :p AND ' . self::DUE . ' ORDER BY r.id FOR UPDATE',
            ['p' => $producerId]
        );
    }

    /** @param list<int> $ids */
    public static function markPaid(array $ids, string $reference): void
    {
        Database::execute(
            "UPDATE reversements SET statut = 'reverse', reference_transfert = :r, reverse_le = NOW() WHERE id IN (" . implode(',', array_map('intval', $ids)) . ')',
            ['r' => $reference]
        );
    }

    /** @return list<array<string,mixed>> total dû par producteur */
    public static function dueByProducer(): array
    {
        return Database::fetchAll(
            'SELECT r.producteur_id, u.nom, u.telephone, SUM(r.montant) AS montant, COUNT(*) AS nb, MIN(r.cree_le) AS depuis
             FROM reversements r JOIN commandes o ON o.id = r.commande_id JOIN producteurs pr ON pr.id = r.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id
             WHERE ' . self::DUE . ' GROUP BY r.producteur_id, u.nom, u.telephone ORDER BY depuis'
        );
    }

    /** @return list<array<string,mixed>> derniers transferts, un par référence et par producteur */
    public static function transfers(int $limit = 50): array
    {
        return Database::fetchAll(
            "SELECT u.nom, r.reference_transfert, SUM(r.montant) AS montant, COUNT(*) AS nb, MAX(r.reverse_le) AS le
             FROM reversements r JOIN producteurs pr ON pr.id = r.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id
             WHERE r.statut = 'reverse' GROUP BY r.producteur_id, u.nom, r.reference_transfert, r.reverse_le ORDER BY le DESC LIMIT " . (int) $limit
        );
    }

    /** @return list<array<string,mixed>> argent d'un producteur, commande par commande */
    public static function forProducer(int $producerId, int $limit = 100): array
    {
        return Database::fetchAll(
            'SELECT r.*, o.sous_total, o.commission, o.statut AS commande_statut FROM reversements r JOIN commandes o ON o.id = r.commande_id
             WHERE r.producteur_id = :p ORDER BY r.cree_le DESC, r.id DESC LIMIT ' . (int) $limit,
            ['p' => $producerId]
        );
    }

    /** @return array{a_venir:int, a_recevoir:int, recu:int} */
    public static function totals(int $producerId): array
    {
        $row = Database::fetchOne(
            "SELECT (SELECT COALESCE(SUM(net_producteur), 0) FROM commandes WHERE producteur_id = :p1 AND statut IN ('payee','confirmee','prete','remise_livreur')) AS a_venir,
                    (SELECT COALESCE(SUM(montant), 0) FROM reversements WHERE producteur_id = :p2 AND statut = 'a_reverser') AS a_recevoir,
                    (SELECT COALESCE(SUM(montant), 0) FROM reversements WHERE producteur_id = :p3 AND statut = 'reverse') AS recu",
            ['p1' => $producerId, 'p2' => $producerId, 'p3' => $producerId]
        );
        return array_map('intval', $row);
    }
}
