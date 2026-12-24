<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Payment
{
    public const OPERATORS = ['wave' => 'Wave', 'orange_money' => 'Orange Money', 'free_money' => 'Free Money'];

    public static function create(array $p, string $provider): void
    {
        Database::execute(
            'INSERT INTO paiements (checkout_id, fournisseur, operateur, telephone_paiement, reference_interne, montant)
             VALUES (:k, :f, :o, :t, :r, :m)',
            ['k' => $p['checkout_id'], 'f' => $provider, 'o' => $p['operateur'], 't' => $p['telephone'], 'r' => $p['reference'], 'm' => $p['montant']]
        );
    }

    public static function started(string $reference, ?string $operatorReference): void
    {
        Database::execute(
            "UPDATE paiements SET statut = 'en_attente', reference_operateur = :o WHERE reference_interne = :r AND statut = 'initie'",
            ['o' => $operatorReference, 'r' => $reference]
        );
    }

    public static function successful(int $checkoutId): ?array
    {
        return Database::fetchOne("SELECT * FROM paiements WHERE checkout_id = :k AND statut = 'reussi' ORDER BY id DESC LIMIT 1", ['k' => $checkoutId]);
    }

    public static function refund(int $orderId, int $paymentId, int $amount, string $reason, int $adminId): void
    {
        Database::execute(
            'INSERT INTO remboursements (commande_id, paiement_id, montant, motif, admin_id) VALUES (:c, :p, :m, :r, :a)',
            ['c' => $orderId, 'p' => $paymentId, 'm' => $amount, 'r' => $reason, 'a' => $adminId]
        );
    }

    public static function refundOf(int $orderId): ?array
    {
        return Database::fetchOne('SELECT montant, motif, cree_le FROM remboursements WHERE commande_id = :c ORDER BY id DESC LIMIT 1', ['c' => $orderId]);
    }

    /** @return list<array<string,mixed>> paiements réussis et remboursements d'un acheteur, du plus récent au plus ancien */
    public static function movements(int $userId, int $limit = 100): array
    {
        return Database::fetchAll(
            "SELECT * FROM (
                SELECT 'paiement' AS sens, p.montant, p.operateur, p.cree_le, (SELECT MIN(o.id) FROM commandes o WHERE o.checkout_id = k.id) AS commande_id,
                       (SELECT COUNT(*) FROM commandes o WHERE o.checkout_id = k.id) AS nb
                FROM paiements p JOIN checkouts k ON k.id = p.checkout_id WHERE k.acheteur_id = :u1 AND p.statut = 'reussi'
                UNION ALL
                SELECT 'remboursement', r.montant, p.operateur, r.cree_le, r.commande_id, 1
                FROM remboursements r JOIN paiements p ON p.id = r.paiement_id JOIN commandes c ON c.id = r.commande_id WHERE c.acheteur_id = :u2
             ) m ORDER BY m.cree_le DESC, m.commande_id DESC LIMIT " . (int) $limit,
            ['u1' => $userId, 'u2' => $userId]
        );
    }

    /** @return array{paye:int, rembourse:int} */
    public static function totals(int $userId): array
    {
        $row = Database::fetchOne(
            "SELECT (SELECT COALESCE(SUM(p.montant), 0) FROM paiements p JOIN checkouts k ON k.id = p.checkout_id WHERE k.acheteur_id = :u1 AND p.statut = 'reussi') AS paye,
                    (SELECT COALESCE(SUM(r.montant), 0) FROM remboursements r JOIN commandes c ON c.id = r.commande_id WHERE c.acheteur_id = :u2) AS rembourse",
            ['u1' => $userId, 'u2' => $userId]
        );
        return array_map('intval', $row);
    }
}
