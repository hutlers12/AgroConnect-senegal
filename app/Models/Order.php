<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Commandes : chiffres des tableaux de bord, listes de chaque espace, changements d'état. */
final class Order
{
    private const PAID = "('payee','confirmee','prete','remise_livreur','livree')";

    /** @return array{a_preparer:int, revenus_mois:int, a_recevoir:int} montants nets, après commission */
    public static function producerSummary(int $producerId): array
    {
        $orders = Database::fetchOne(
            "SELECT COUNT(*) AS n FROM commandes WHERE producteur_id = :p AND statut IN ('payee','confirmee')",
            ['p' => $producerId]
        );
        // Un reversement est créé à la livraison (RG5).
        $money = Database::fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN cree_le >= DATE_FORMAT(NOW(), '%Y-%m-01') THEN montant ELSE 0 END), 0) AS mois,
                    COALESCE(SUM(CASE WHEN statut = 'a_reverser' THEN montant ELSE 0 END), 0) AS du
             FROM reversements WHERE producteur_id = :p AND statut <> 'annule'",
            ['p' => $producerId]
        );
        return ['a_preparer' => (int) $orders['n'], 'revenus_mois' => (int) $money['mois'], 'a_recevoir' => (int) $money['du']];
    }

    /** @return array{en_cours:int, livrees:int} */
    public static function buyerSummary(int $userId): array
    {
        $row = Database::fetchOne(
            "SELECT COALESCE(SUM(statut IN ('payee','confirmee','prete','remise_livreur')), 0) AS en_cours,
                    COALESCE(SUM(statut = 'livree'), 0) AS livrees
             FROM commandes WHERE acheteur_id = :u",
            ['u' => $userId]
        );
        return ['en_cours' => (int) $row['en_cours'], 'livrees' => (int) $row['livrees']];
    }

    /** Numéro montré aux utilisateurs : 42 → « AGC-0042 ». */
    public static function reference(int $id): string
    {
        return 'AGC-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }

    /** @return list<array<string,mixed>> commandes d'un acheteur, avec nombre d'articles et photo du premier */
    public static function forBuyer(int $userId, int $limit = 100): array
    {
        return Database::fetchAll(
            "SELECT o.*, u.nom AS producteur,
                    (SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = o.id) AS nb_articles,
                    (SELECT p.photo FROM lignes_commande l JOIN produits p ON p.id = l.produit_id WHERE l.commande_id = o.id ORDER BY l.id LIMIT 1) AS photo
             FROM commandes o JOIN producteurs pr ON pr.id = o.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id
             WHERE o.acheteur_id = :u ORDER BY o.cree_le DESC, o.id DESC LIMIT " . (int) $limit,
            ['u' => $userId]
        );
    }

    public static function findForBuyer(int $id, int $userId): ?array
    {
        return Database::fetchOne(
            'SELECT o.*, u.nom AS producteur, k.adresse, k.date_livraison, z.nom AS zone_livraison, s.libelle AS creneau
             FROM commandes o JOIN producteurs pr ON pr.id = o.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id
             JOIN checkouts k ON k.id = o.checkout_id JOIN zones_livraison z ON z.id = k.zone_id JOIN creneaux_livraison s ON s.id = k.creneau_id
             WHERE o.id = :id AND o.acheteur_id = :u',
            ['id' => $id, 'u' => $userId]
        );
    }

    /** @return list<array<string,mixed>> */
    public static function lines(int $id): array
    {
        return Database::fetchAll(
            'SELECT l.*, p.photo FROM lignes_commande l JOIN produits p ON p.id = l.produit_id WHERE l.commande_id = :id ORDER BY l.id',
            ['id' => $id]
        );
    }

    /** @return array<string,int> achats payés par jour : date AAAA-MM-JJ => FCFA, du plus ancien à aujourd'hui */
    public static function dailySpend(int $userId, int $days): array
    {
        return self::daily('acheteur_id', 'total', $userId, $days);
    }

    /** @return array<string,int> ventes payées par jour, avant commission */
    public static function dailySales(int $producerId, int $days): array
    {
        return self::daily('producteur_id', 'sous_total', $producerId, $days);
    }

    /** $owner et $amount sont des noms de colonnes fixés ci-dessus, jamais une donnée de la requête. */
    private static function daily(string $owner, string $amount, int $id, int $days): array
    {
        $start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $totals = array_column(Database::fetchAll(
            "SELECT DATE(cree_le) AS jour, SUM($amount) AS montant FROM commandes
             WHERE $owner = :id AND cree_le >= :d AND statut IN " . self::PAID . ' GROUP BY DATE(cree_le)',
            ['id' => $id, 'd' => $start]
        ), 'montant', 'jour');
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $day = date('Y-m-d', strtotime("$start +$i days"));
            $series[$day] = (int) ($totals[$day] ?? 0);
        }
        return $series;
    }

    /** Économies de l'acheteur : différence entre l'ancien prix et le prix promotionnel payé. */
    public static function savings(int $userId): int
    {
        return (int) Database::fetchOne(
            'SELECT COALESCE(SUM((CAST(l.prix_barre AS SIGNED) - l.prix_unitaire) * l.quantite), 0) AS n
             FROM lignes_commande l JOIN commandes o ON o.id = l.commande_id
             WHERE o.acheteur_id = :u AND l.prix_barre > l.prix_unitaire AND o.statut IN ' . self::PAID,
            ['u' => $userId]
        )['n'];
    }

    /** @return array{commandes:int, ventes:int, commission:int, a_reverser:int} */
    public static function platformSummary(): array
    {
        $row = Database::fetchOne(
            'SELECT COUNT(*) AS commandes, COALESCE(SUM(sous_total), 0) AS ventes, COALESCE(SUM(commission), 0) AS commission
             FROM commandes WHERE statut IN ' . self::PAID
        );
        $due = Database::fetchOne("SELECT COALESCE(SUM(montant), 0) AS n FROM reversements WHERE statut = 'a_reverser'");
        return [
            'commandes' => (int) $row['commandes'], 'ventes' => (int) $row['ventes'],
            'commission' => (int) $row['commission'], 'a_reverser' => (int) $due['n'],
        ];
    }

    // ------------------------------------------------------------------ Création et changements d'état

    /** @param array{lines:list<array<string,mixed>>, sous_total:int, frais:int, commission:int, net:int} $o voir OrderFlow::split */
    public static function create(int $checkoutId, int $userId, int $producerId, float $rate, array $o): int
    {
        Database::execute(
            'INSERT INTO commandes (checkout_id, acheteur_id, producteur_id, sous_total, frais_livraison, total, taux_commission, commission, net_producteur)
             VALUES (:k, :u, :p, :s, :f, :t, :r, :c, :n)',
            ['k' => $checkoutId, 'u' => $userId, 'p' => $producerId, 's' => $o['sous_total'], 'f' => $o['frais'], 't' => $o['sous_total'] + $o['frais'],
             'r' => $rate, 'c' => $o['commission'], 'n' => $o['net']]
        );
        $id = Database::lastId();
        foreach ($o['lines'] as $l) {
            Database::execute(
                'INSERT INTO lignes_commande (commande_id, produit_id, nom_produit, unite, quantite, prix_unitaire, prix_barre, total_ligne)
                 VALUES (:o, :p, :n, :u, :q, :pu, :pb, :t)',
                ['o' => $id, 'p' => $l['id'], 'n' => $l['nom'], 'u' => $l['unite'], 'q' => $l['quantite'], 'pu' => $l['prix_unitaire'],
                 'pb' => $l['prix_barre'], 't' => (int) $l['quantite'] * (int) $l['prix_unitaire']]
            );
        }
        self::record($id, null, 'en_attente_paiement', $userId, null);
        return $id;
    }

    /** Commande verrouillée, avec le compte du producteur. */
    public static function lock(int $id): ?array
    {
        if (Database::fetchOne('SELECT id FROM commandes WHERE id = :id FOR UPDATE', ['id' => $id]) === null) {
            return null;
        }
        return Database::fetchOne(
            'SELECT o.*, pr.utilisateur_id AS producteur_utilisateur_id FROM commandes o JOIN producteurs pr ON pr.id = o.producteur_id WHERE o.id = :id',
            ['id' => $id]
        );
    }

    /** À appeler sur une commande verrouillée. */
    public static function change(array $order, string $to, ?int $userId, ?string $comment = null): void
    {
        Database::execute('UPDATE commandes SET statut = :s WHERE id = :id', ['s' => $to, 'id' => $order['id']]);
        self::record((int) $order['id'], $order['statut'], $to, $userId, $comment);
    }

    /** Résultat du paiement, pour toutes les commandes du panier. */
    public static function changeByCheckout(int $checkoutId, string $to): void
    {
        foreach (Database::fetchAll('SELECT id, statut FROM commandes WHERE checkout_id = :k ORDER BY id', ['k' => $checkoutId]) as $o) {
            self::change($o, $to, null);
        }
    }

    private static function record(int $id, ?string $from, string $to, ?int $userId, ?string $comment): void
    {
        Database::execute(
            'INSERT INTO historique_statuts (commande_id, ancien_statut, nouveau_statut, utilisateur_id, commentaire) VALUES (:c, :a, :n, :u, :t)',
            ['c' => $id, 'a' => $from, 'n' => $to, 'u' => $userId, 't' => $comment]
        );
    }

    // ------------------------------------------------------------------ Lecture

    /** @return array<string,string> état => date du dernier passage */
    public static function dates(int $id): array
    {
        return array_column(Database::fetchAll(
            'SELECT nouveau_statut, MAX(cree_le) AS le FROM historique_statuts WHERE commande_id = :c GROUP BY nouveau_statut',
            ['c' => $id]
        ), 'le', 'nouveau_statut');
    }

    public static function deliveredAt(int $id): ?string
    {
        return self::dates($id)['livree'] ?? Database::fetchOne("SELECT cree_le FROM commandes WHERE id = :c AND statut = 'livree'", ['c' => $id])['cree_le'] ?? null;
    }

    public static function statusBeforeDispute(int $id): string
    {
        return (string) Database::fetchOne(
            "SELECT ancien_statut FROM historique_statuts WHERE commande_id = :c AND nouveau_statut = 'litige' ORDER BY id DESC LIMIT 1",
            ['c' => $id]
        )['ancien_statut'];
    }

    /** @return list<array<string,mixed>> */
    public static function ofCheckout(int $checkoutId): array
    {
        return Database::fetchAll(
            'SELECT o.*, pr.utilisateur_id AS producteur_utilisateur_id, u.nom AS producteur
             FROM commandes o JOIN producteurs pr ON pr.id = o.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id WHERE o.checkout_id = :k ORDER BY o.id',
            ['k' => $checkoutId]
        );
    }

    public static function activeInCheckout(int $checkoutId): int
    {
        return (int) Database::fetchOne("SELECT COUNT(*) AS n FROM commandes WHERE checkout_id = :k AND statut <> 'annulee'", ['k' => $checkoutId])['n'];
    }

    /** Commande complète, pour le producteur et l'administrateur. */
    public static function find(int $id): ?array
    {
        return Database::fetchOne(self::FULL . ' WHERE o.id = :id', ['id' => $id]);
    }

    /** Commande payée de ce producteur. */
    public static function findForProducer(int $id, int $producerId): ?array
    {
        return Database::fetchOne(self::FULL . " WHERE o.id = :id AND o.producteur_id = :p AND k.statut = 'paye'", ['id' => $id, 'p' => $producerId]);
    }

    private const FULL = 'SELECT o.*, k.adresse, k.date_livraison, k.statut AS checkout_statut, z.nom AS zone_livraison, s.libelle AS creneau,
            a.nom AS acheteur, a.telephone AS acheteur_telephone, u.nom AS producteur, u.telephone AS producteur_telephone,
            (SELECT COUNT(*) FROM lignes_commande l WHERE l.commande_id = o.id) AS nb_articles
        FROM commandes o JOIN checkouts k ON k.id = o.checkout_id JOIN zones_livraison z ON z.id = k.zone_id JOIN creneaux_livraison s ON s.id = k.creneau_id
        JOIN utilisateurs a ON a.id = o.acheteur_id JOIN producteurs pr ON pr.id = o.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id';

    /** Filtres des listes du producteur et de l'administrateur. */
    private const GROUPS = [
        'a_preparer' => "o.statut IN ('payee','confirmee')",
        'en_route'   => "o.statut IN ('prete','remise_livreur')",
        'livrees'    => "o.statut = 'livree'",
        'litiges'    => "o.statut = 'litige'",
        'annulees'   => "o.statut = 'annulee'",
        'toutes'     => '1 = 1',
    ];

    /** @return list<array<string,mixed>> commandes payées ; $producerId null = toute la plateforme */
    public static function listed(?int $producerId, string $group, int $limit = 200, ?string $q = null): array
    {
        [$scope, $params] = self::scope($producerId);
        if ($q !== null && $q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $scope .= ' AND (a.nom LIKE :q1 OR u.nom LIKE :q2 OR o.id = :q3)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => (int) preg_replace('/\D/', '', $q)];
        }
        $order = in_array($group, ['a_preparer', 'en_route'], true) ? 'k.date_livraison, o.id' : 'o.cree_le DESC, o.id DESC';
        return Database::fetchAll(self::FULL . " WHERE $scope AND " . (self::GROUPS[$group] ?? self::GROUPS['toutes']) . " ORDER BY $order LIMIT " . (int) $limit, $params);
    }

    /** @return array<string,int> nombre de commandes payées par filtre */
    public static function groupCounts(?int $producerId): array
    {
        [$scope, $params] = self::scope($producerId);
        $cols = [];
        foreach (self::GROUPS as $key => $where) {
            $cols[] = "COALESCE(SUM($where), 0) AS $key";
        }
        return array_map('intval', Database::fetchOne('SELECT ' . implode(', ', $cols) . " FROM commandes o JOIN checkouts k ON k.id = o.checkout_id WHERE $scope", $params));
    }

    /** @return array{0:string, 1:array<string,int>} */
    private static function scope(?int $producerId): array
    {
        return $producerId === null ? ["k.statut = 'paye'", []] : ["k.statut = 'paye' AND o.producteur_id = :p", ['p' => $producerId]];
    }

    // ------------------------------------------------------------------ Ventes de la plateforme

    /** @return array<string,int> ventes payées par jour */
    public static function platformDaily(int $days): array
    {
        return self::daily('1', 'sous_total', 1, $days);
    }

    /** @return array{commandes:int, ventes:int, commission:int, livraison:int, acheteurs:int} */
    public static function platformPeriod(int $days): array
    {
        return array_map('intval', Database::fetchOne(
            'SELECT COUNT(*) AS commandes, COALESCE(SUM(sous_total), 0) AS ventes, COALESCE(SUM(commission), 0) AS commission,
                    COALESCE(SUM(frais_livraison), 0) AS livraison, COUNT(DISTINCT acheteur_id) AS acheteurs
             FROM commandes WHERE cree_le >= :d AND statut IN ' . self::PAID,
            ['d' => date('Y-m-d', strtotime('-' . ($days - 1) . ' days'))]
        ));
    }

    /** @param 'produits'|'producteurs'|'regions' $by @return list<array{nom:string, montant:int}> */
    public static function best(string $by, int $days, int $limit = 5): array
    {
        $column = ['produits' => 'l.nom_produit', 'producteurs' => 'u.nom', 'regions' => 'pr.region'][$by];
        return Database::fetchAll(
            "SELECT $column AS nom, SUM(l.total_ligne) AS montant FROM lignes_commande l JOIN commandes o ON o.id = l.commande_id
             JOIN producteurs pr ON pr.id = o.producteur_id JOIN utilisateurs u ON u.id = pr.utilisateur_id
             WHERE o.cree_le >= :d AND o.statut IN " . self::PAID . " GROUP BY $column ORDER BY montant DESC, nom LIMIT " . (int) $limit,
            ['d' => date('Y-m-d', strtotime('-' . ($days - 1) . ' days'))]
        );
    }
}
