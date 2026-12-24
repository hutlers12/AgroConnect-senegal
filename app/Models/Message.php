<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Messages entre un acheteur et un producteur (une conversation par couple). */
final class Message
{
    public const PER_HOUR = 30;

    /** @return list<array<string,mixed>> */
    public static function between(int $buyerId, int $producerId): array
    {
        return array_reverse(Database::fetchAll(
            'SELECT id, auteur_id, texte, cree_le FROM messages WHERE acheteur_id = :a AND producteur_id = :p ORDER BY id DESC LIMIT 200',
            ['a' => $buyerId, 'p' => $producerId]
        ));
    }

    public static function send(int $buyerId, int $producerId, int $authorId, string $text): void
    {
        Database::execute(
            'INSERT INTO messages (acheteur_id, producteur_id, auteur_id, texte) VALUES (:a, :p, :u, :t)',
            ['a' => $buyerId, 'p' => $producerId, 'u' => $authorId, 't' => $text]
        );
    }

    public static function sentLastHour(int $authorId): int
    {
        return (int) Database::fetchOne('SELECT COUNT(*) AS n FROM messages WHERE auteur_id = :u AND cree_le > NOW() - INTERVAL 1 HOUR', ['u' => $authorId])['n'];
    }

    public static function markRead(int $buyerId, int $producerId, int $readerId): void
    {
        Database::execute(
            'UPDATE messages SET lu_le = NOW() WHERE acheteur_id = :a AND producteur_id = :p AND auteur_id <> :u AND lu_le IS NULL',
            ['a' => $buyerId, 'p' => $producerId, 'u' => $readerId]
        );
    }

    /** @return list<array<string,mixed>> conversations de l'acheteur : id du producteur, nom, dernier message, non_lus */
    public static function inboxOfBuyer(int $userId): array
    {
        return self::inbox('m.acheteur_id = :o', 'm.producteur_id', 'JOIN producteurs pr ON pr.id = x.autre JOIN utilisateurs u ON u.id = pr.utilisateur_id', $userId, $userId);
    }

    /** @return list<array<string,mixed>> conversations du producteur : id de l'acheteur, nom, dernier message, non_lus */
    public static function inboxOfProducer(int $producerId, int $userId): array
    {
        return self::inbox('m.producteur_id = :o', 'm.acheteur_id', 'JOIN utilisateurs u ON u.id = x.autre', $producerId, $userId);
    }

    public static function unreadForBuyer(int $userId): int
    {
        return (int) Database::fetchOne('SELECT COUNT(*) AS n FROM messages WHERE acheteur_id = :a AND auteur_id <> :u AND lu_le IS NULL', ['a' => $userId, 'u' => $userId])['n'];
    }

    public static function unreadForProducer(int $producerId, int $userId): int
    {
        return (int) Database::fetchOne('SELECT COUNT(*) AS n FROM messages WHERE producteur_id = :p AND auteur_id <> :u AND lu_le IS NULL', ['p' => $producerId, 'u' => $userId])['n'];
    }

    /** L'acheteur, seulement s'il a déjà écrit à ce producteur ou payé chez lui. */
    public static function contactOfProducer(int $producerId, int $buyerId): ?array
    {
        return Database::fetchOne(
            "SELECT u.id, u.nom FROM utilisateurs u WHERE u.id = :a AND u.role = 'acheteur' AND (
                EXISTS (SELECT 1 FROM messages m WHERE m.acheteur_id = u.id AND m.producteur_id = :p1)
                OR EXISTS (SELECT 1 FROM commandes o JOIN checkouts k ON k.id = o.checkout_id WHERE o.acheteur_id = u.id AND o.producteur_id = :p2 AND k.statut = 'paye'))",
            ['a' => $buyerId, 'p1' => $producerId, 'p2' => $producerId]
        );
    }

    /** Les fragments SQL sont fixés ci-dessus, jamais une donnée de la requête. */
    private static function inbox(string $where, string $other, string $join, int $ownerId, int $readerId): array
    {
        return Database::fetchAll(
            "SELECT x.autre AS id, u.nom, d.texte, d.cree_le, x.non_lus
             FROM (SELECT $other AS autre, MAX(m.id) AS dernier, SUM(m.auteur_id <> :u AND m.lu_le IS NULL) AS non_lus FROM messages m WHERE $where GROUP BY $other) x
             JOIN messages d ON d.id = x.dernier $join ORDER BY x.dernier DESC LIMIT 200",
            ['o' => $ownerId, 'u' => $readerId]
        );
    }
}
