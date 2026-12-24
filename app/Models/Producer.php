<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Producer
{
    /** Le statut de validation n'est jamais fourni par l'appelant : la base impose « en_attente ». */
    public static function create(int $userId, string $region, string $commune, ?string $village, string $cultures): int
    {
        Database::execute(
            'INSERT INTO producteurs (utilisateur_id, region, zone, commune, village, cultures)
             VALUES (:u, :r, :z, :c, :v, :cu)',
            ['u' => $userId, 'r' => $region, 'z' => $region, 'c' => $commune, 'v' => $village, 'cu' => $cultures]
        );
        return Database::lastId();
    }

    public static function findByUserId(int $userId): ?array
    {
        return Database::fetchOne('SELECT * FROM producteurs WHERE utilisateur_id = :u', ['u' => $userId]);
    }

    /** Fiche producteur avec nom et téléphone du compte. */
    public static function find(int $id): ?array
    {
        return Database::fetchOne(
            'SELECT p.*, u.nom, u.telephone FROM producteurs p JOIN utilisateurs u ON u.id = p.utilisateur_id WHERE p.id = :id',
            ['id' => $id]
        );
    }

    /** @return list<array<string,mixed>> du plus ancien au plus récent (les plus anciens attendent depuis le plus longtemps) */
    public static function listForAdmin(string $statut, string $q, int $limit = 200): array
    {
        $where = [];
        $params = [];
        if ($statut !== 'tous') {
            $where[] = 'p.statut_validation = :s';
            $params['s'] = $statut;
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $or = ['u.nom LIKE :q1', 'p.commune LIKE :q2', 'p.region LIKE :q3', 'p.cultures LIKE :q4'];
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
            $digits = preg_replace('/\D/', '', $q) ?? '';
            if (strlen($digits) >= 3) {
                $or[] = 'u.telephone LIKE :q5';
                $params['q5'] = '%' . $digits . '%';
            }
            $where[] = '(' . implode(' OR ', $or) . ')';
        }
        $sql = 'SELECT p.*, u.nom, u.telephone, u.cree_le AS inscrit_le
                FROM producteurs p JOIN utilisateurs u ON u.id = p.utilisateur_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY p.cree_le ASC, p.id ASC LIMIT ' . (int) $limit;
        return Database::fetchAll($sql, $params);
    }

    /** @return list<array<string,mixed>> producteurs validés, les mieux notés d'abord */
    public static function ranking(int $limit = 200): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.region, p.commune, p.cultures, u.nom, AVG(a.note) AS note, COUNT(a.id) AS nb_avis
             FROM producteurs p JOIN utilisateurs u ON u.id = p.utilisateur_id LEFT JOIN avis a ON a.producteur_id = p.id
             WHERE p.statut_validation = 'valide' AND u.statut = 'actif'
             GROUP BY p.id, p.region, p.commune, p.cultures, u.nom
             ORDER BY note DESC, nb_avis DESC, u.nom LIMIT " . (int) $limit
        );
    }

    /** @return array<string,int> producteurs validés par région : région => nombre */
    public static function countByRegion(): array
    {
        $rows = Database::fetchAll(
            "SELECT p.region, COUNT(*) AS n FROM producteurs p JOIN utilisateurs u ON u.id = p.utilisateur_id
             WHERE p.statut_validation = 'valide' AND u.statut = 'actif' GROUP BY p.region ORDER BY n DESC, p.region"
        );
        return array_map('intval', array_column($rows, 'n', 'region'));
    }

    /** @return array<string,int> */
    public static function countsByStatus(): array
    {
        $counts = ['en_attente' => 0, 'valide' => 0, 'refuse' => 0, 'suspendu' => 0];
        foreach (Database::fetchAll('SELECT statut_validation AS s, COUNT(*) AS n FROM producteurs GROUP BY statut_validation') as $row) {
            $counts[$row['s']] = (int) $row['n'];
        }
        return $counts;
    }

    /**
     * Change le statut seulement si le statut actuel est dans $from (garde contre les doubles clics
     * et les deux administrateurs simultanés). Retourne false si rien n'a été modifié.
     *
     * @param list<string> $from
     */
    public static function transition(int $id, array $from, string $to, ?int $adminId, ?string $motif): bool
    {
        $set = match ($to) {
            'valide'   => 'statut_validation = :to, motif_refus = NULL, valide_le = NOW(), valide_par = :admin',
            'refuse'   => 'statut_validation = :to, motif_refus = :motif, valide_le = NULL, valide_par = NULL',
            'suspendu' => 'statut_validation = :to, motif_refus = :motif',
            default    => throw new \InvalidArgumentException("Statut inconnu : $to"),
        };
        $params = ['to' => $to, 'id' => $id];
        if ($to === 'valide') {
            $params['admin'] = $adminId;
        } else {
            $params['motif'] = $motif;
        }
        $in = [];
        foreach (array_values($from) as $i => $status) {
            $in[] = ':f' . $i;
            $params['f' . $i] = $status;
        }
        $sql = "UPDATE producteurs SET $set WHERE id = :id AND statut_validation IN (" . implode(',', $in) . ')';
        return Database::execute($sql, $params) === 1;
    }
}
