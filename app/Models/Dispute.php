<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Dispute
{
    public static function open(int $orderId, int $userId, string $reason): void
    {
        Database::execute('INSERT INTO litiges (commande_id, ouvert_par, motif) VALUES (:c, :u, :m)', ['c' => $orderId, 'u' => $userId, 'm' => $reason]);
    }

    /** @param 'resolu'|'rejete' $status resolu = remboursé, rejete = clos sans remboursement */
    public static function close(int $orderId, int $adminId, string $status, string $resolution): void
    {
        Database::execute(
            "UPDATE litiges SET statut = :s, resolution = :r, traite_par = :a, resolu_le = NOW() WHERE commande_id = :c AND statut IN ('ouvert', 'en_cours')",
            ['s' => $status, 'r' => $resolution, 'a' => $adminId, 'c' => $orderId]
        );
    }

    /** Dernier litige de la commande. */
    public static function ofOrder(int $orderId): ?array
    {
        return Database::fetchOne(
            'SELECT l.*, u.nom AS auteur, u.role AS auteur_role FROM litiges l JOIN utilisateurs u ON u.id = l.ouvert_par WHERE l.commande_id = :c ORDER BY l.id DESC LIMIT 1',
            ['c' => $orderId]
        );
    }

    /** @return list<array<string,mixed>> ouverts d'abord (les plus anciens en tête), puis les derniers clos */
    public static function all(int $limit = 100): array
    {
        return Database::fetchAll(
            "SELECT l.*, u.nom AS auteur, o.total FROM litiges l JOIN utilisateurs u ON u.id = l.ouvert_par JOIN commandes o ON o.id = l.commande_id
             ORDER BY l.statut IN ('ouvert', 'en_cours') DESC, l.resolu_le DESC, l.cree_le LIMIT " . (int) $limit
        );
    }

    public static function countOpen(): int
    {
        return (int) Database::fetchOne("SELECT COUNT(*) AS n FROM litiges WHERE statut IN ('ouvert', 'en_cours')")['n'];
    }
}
