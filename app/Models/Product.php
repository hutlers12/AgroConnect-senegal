<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Product
{
    public const UNITS = ['kg', 'sac', 'caisse'];

    /** Conditions pour qu'un acheteur voie un produit (RG1 : un produit épuisé n'est plus visible). */
    private const VISIBLE = "p.statut = 'actif' AND p.quantite_disponible > p.quantite_reservee
        AND pr.statut_validation = 'valide' AND u.statut = 'actif'";

    /** Filtres de la page « Mes produits ». */
    private const FILTERS = [
        'tous'       => "p.statut <> 'supprime'",
        'en_ligne'   => "p.statut = 'actif' AND p.quantite_disponible > p.quantite_reservee",
        'epuise'     => "p.statut = 'actif' AND p.quantite_disponible <= p.quantite_reservee",
        'hors_ligne' => "p.statut IN ('hors_ligne', 'suspendu')",
    ];

    /** État montré au producteur : en_ligne, epuise, hors_ligne ou suspendu. */
    public static function state(array $product): string
    {
        if ($product['statut'] !== 'actif') {
            return (string) $product['statut'];
        }
        return (int) $product['quantite_disponible'] > (int) $product['quantite_reservee'] ? 'en_ligne' : 'epuise';
    }

    /** @return list<array<string,mixed>> */
    public static function forProducer(int $producerId, string $filter = 'tous', int $limit = 200): array
    {
        $where = self::FILTERS[$filter] ?? self::FILTERS['tous'];
        return Database::fetchAll(
            "SELECT p.*, c.nom AS categorie FROM produits p JOIN categories c ON c.id = p.categorie_id
             WHERE p.producteur_id = :p AND $where ORDER BY p.maj_le DESC, p.id DESC LIMIT " . (int) $limit,
            ['p' => $producerId]
        );
    }

    /** @return array<string,int> nombre de produits par filtre */
    public static function countsForProducer(int $producerId): array
    {
        $cols = [];
        foreach (self::FILTERS as $key => $where) {
            $cols[] = "COALESCE(SUM($where), 0) AS $key";
        }
        $row = Database::fetchOne('SELECT ' . implode(', ', $cols) . ' FROM produits p WHERE p.producteur_id = :p', ['p' => $producerId]);
        return array_map('intval', $row ?? []);
    }

    /** Le produit, seulement s'il appartient à ce producteur et n'est pas supprimé. */
    public static function findForProducer(int $id, int $producerId, bool $lock = false): ?array
    {
        return Database::fetchOne(
            "SELECT * FROM produits WHERE id = :id AND producteur_id = :p AND statut <> 'supprime'" . ($lock ? ' FOR UPDATE' : ''),
            ['id' => $id, 'p' => $producerId]
        );
    }

    /** Produit + catégorie + producteur + note (moyenne des avis des commandes qui contiennent ce produit). */
    private const DETAILS = 'SELECT p.*, c.nom AS categorie, u.nom AS producteur, pr.region, pr.commune, r.note, COALESCE(r.nb_avis, 0) AS nb_avis,
            (' . self::VISIBLE . ') AS visible
        FROM produits p
        JOIN categories c ON c.id = p.categorie_id
        JOIN producteurs pr ON pr.id = p.producteur_id
        JOIN utilisateurs u ON u.id = pr.utilisateur_id
        LEFT JOIN (SELECT l.produit_id, AVG(a.note) AS note, COUNT(*) AS nb_avis
                   FROM avis a JOIN lignes_commande l ON l.commande_id = a.commande_id GROUP BY l.produit_id) r ON r.produit_id = p.id';

    private const SORTS = [
        'vedette' => '(p.photo IS NOT NULL) DESC, r.note DESC, p.cree_le DESC, p.id DESC',
        'recent'  => 'p.cree_le DESC, p.id DESC',
        'prix'    => 'p.prix_unitaire ASC, p.id DESC',
    ];

    /**
     * Récoltes visibles par les acheteurs.
     * @param array{q?:string, categorie?:int, producteur?:int, region?:string, promo?:bool, bio?:bool} $filters
     * @return list<array<string,mixed>>
     */
    public static function search(array $filters = [], string $sort = 'recent', int $limit = 60): array
    {
        $where = [self::VISIBLE];
        $params = [];
        if (($filters['q'] ?? '') !== '') {
            $like = '%' . addcslashes($filters['q'], '\\%_') . '%';
            $where[] = '(p.nom LIKE :q1 OR u.nom LIKE :q2 OR pr.commune LIKE :q3 OR c.nom LIKE :q4)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if (($filters['categorie'] ?? 0) > 0) {
            $where[] = 'p.categorie_id = :cat';
            $params['cat'] = $filters['categorie'];
        }
        if (($filters['producteur'] ?? 0) > 0) {
            $where[] = 'p.producteur_id = :prod';
            $params['prod'] = $filters['producteur'];
        }
        if (($filters['region'] ?? '') !== '') {
            $where[] = 'pr.region = :reg';
            $params['reg'] = $filters['region'];
        }
        if ($filters['promo'] ?? false) {
            $where[] = 'p.prix_barre > p.prix_unitaire';
        }
        if ($filters['bio'] ?? false) {
            $where[] = 'p.bio = 1';
        }
        return Database::fetchAll(
            self::DETAILS . ' WHERE ' . implode(' AND ', $where)
            . ' ORDER BY ' . (self::SORTS[$sort] ?? self::SORTS['recent']) . ' LIMIT ' . (int) $limit,
            $params
        );
    }

    public static function findVisible(int $id): ?array
    {
        return Database::fetchOne(self::DETAILS . ' WHERE p.id = :id AND ' . self::VISIBLE, ['id' => $id]);
    }

    /** @return list<array<string,mixed>> favoris, y compris ceux qui ne sont plus disponibles (visible = 0) */
    public static function favoritesOf(int $userId): array
    {
        return Database::fetchAll(
            self::DETAILS . " JOIN favoris f ON f.produit_id = p.id WHERE f.utilisateur_id = :u AND p.statut <> 'supprime' ORDER BY f.cree_le DESC, p.id DESC",
            ['u' => $userId]
        );
    }

    public static function recordView(int $userId, int $id): void
    {
        Database::execute(
            'INSERT INTO consultations (utilisateur_id, produit_id) VALUES (:u, :p) ON DUPLICATE KEY UPDATE vu_le = NOW()',
            ['u' => $userId, 'p' => $id]
        );
    }

    /** @return list<array<string,mixed>> */
    public static function recentlyViewed(int $userId, int $limit): array
    {
        return Database::fetchAll(
            self::DETAILS . ' JOIN consultations v ON v.produit_id = p.id WHERE v.utilisateur_id = :u AND ' . self::VISIBLE
            . ' ORDER BY v.vu_le DESC LIMIT ' . (int) $limit,
            ['u' => $userId]
        );
    }

    /**
     * Produits des catégories que l'acheteur achète, aime ou consulte ; à défaut, les mieux notés.
     * @param list<int> $exclude produits déjà affichés ailleurs sur la page
     * @return list<array<string,mixed>>
     */
    public static function recommended(int $userId, array $exclude, int $limit): array
    {
        $not = implode(',', array_map('intval', $exclude ?: [0]));
        return Database::fetchAll(
            self::DETAILS . ' LEFT JOIN (
                SELECT x.categorie_id, COUNT(*) AS poids FROM (
                    SELECT p1.categorie_id FROM lignes_commande l JOIN commandes o ON o.id = l.commande_id JOIN produits p1 ON p1.id = l.produit_id WHERE o.acheteur_id = :u1
                    UNION ALL SELECT p2.categorie_id FROM favoris f JOIN produits p2 ON p2.id = f.produit_id WHERE f.utilisateur_id = :u2
                    UNION ALL SELECT p3.categorie_id FROM consultations v JOIN produits p3 ON p3.id = v.produit_id WHERE v.utilisateur_id = :u3
                ) x GROUP BY x.categorie_id
             ) g ON g.categorie_id = p.categorie_id
             WHERE ' . self::VISIBLE . " AND p.id NOT IN ($not)
             ORDER BY COALESCE(g.poids, 0) DESC, r.note DESC, p.cree_le DESC, p.id DESC LIMIT " . (int) $limit,
            ['u1' => $userId, 'u2' => $userId, 'u3' => $userId]
        );
    }

    /** @return list<array<string,mixed>> lignes du panier avec quantite et disponible */
    public static function inCartOf(int $userId): array
    {
        return Database::fetchAll(
            str_replace('SELECT p.*,', 'SELECT p.*, k.quantite, p.quantite_disponible - p.quantite_reservee AS disponible,', self::DETAILS)
            . ' JOIN panier_lignes k ON k.produit_id = p.id WHERE k.utilisateur_id = :u ORDER BY k.cree_le, p.id',
            ['u' => $userId]
        );
    }

    /** Réduction en %, ou 0 sans promotion. */
    public static function discount(array $product): int
    {
        $old = (int) ($product['prix_barre'] ?? 0);
        $price = (int) $product['prix_unitaire'];
        return $old > $price ? (int) round(100 * ($old - $price) / $old) : 0;
    }

    public static function countVisible(): int
    {
        return (int) Database::fetchOne(
            'SELECT COUNT(*) AS n FROM produits p JOIN producteurs pr ON pr.id = p.producteur_id
             JOIN utilisateurs u ON u.id = pr.utilisateur_id WHERE ' . self::VISIBLE
        )['n'];
    }

    /** @param array<string,mixed> $d données validées (voir ProductService) */
    public static function create(int $producerId, array $d): int
    {
        Database::execute(
            'INSERT INTO produits (producteur_id, categorie_id, nom, description, bio, photo, quantite_disponible, unite, prix_unitaire, prix_barre, date_disponibilite)
             VALUES (:p, :c, :n, :d, :b, :ph, :q, :u, :pu, :pb, :dd)',
            ['p' => $producerId] + self::params($d)
        );
        return Database::lastId();
    }

    public static function update(int $id, array $d): void
    {
        Database::execute(
            'UPDATE produits SET categorie_id = :c, nom = :n, description = :d, bio = :b, photo = :ph, quantite_disponible = :q,
             unite = :u, prix_unitaire = :pu, prix_barre = :pb, date_disponibilite = :dd WHERE id = :id',
            ['id' => $id] + self::params($d)
        );
    }

    public static function setStatus(int $id, string $status): void
    {
        Database::execute('UPDATE produits SET statut = :s WHERE id = :id', ['s' => $status, 'id' => $id]);
    }

    /** Copie le prix et le stock actuels dans l'historique (statistiques, IA). */
    public static function recordHistory(int $id, ?int $userId, string $action): void
    {
        Database::execute(
            'INSERT INTO historique_produits (produit_id, utilisateur_id, action, prix_unitaire, quantite_disponible, unite)
             SELECT id, :u, :a, prix_unitaire, quantite_disponible, unite FROM produits WHERE id = :id',
            ['u' => $userId, 'a' => $action, 'id' => $id]
        );
    }

    private static function params(array $d): array
    {
        return [
            'c' => $d['categorie_id'], 'n' => $d['nom'], 'd' => $d['description'], 'ph' => $d['photo'],
            'q' => $d['quantite_disponible'], 'u' => $d['unite'], 'pu' => $d['prix_unitaire'], 'dd' => $d['date_disponibilite'],
            'b' => $d['bio'] ? 1 : 0, 'pb' => $d['prix_barre'],
        ];
    }
}
