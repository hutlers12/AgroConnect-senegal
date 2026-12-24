<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Notification
{
    /** @return list<array<string,mixed>> */
    public static function latestFor(int $userId, int $limit): array
    {
        return Database::fetchAll(
            'SELECT lu_le, sujet, message, cree_le FROM notifications WHERE utilisateur_id = :u ORDER BY id DESC LIMIT ' . (int) $limit,
            ['u' => $userId]
        );
    }

    public static function countUnread(int $userId): int
    {
        return (int) Database::fetchOne('SELECT COUNT(*) AS n FROM notifications WHERE utilisateur_id = :u AND lu_le IS NULL', ['u' => $userId])['n'];
    }

    public static function markAllRead(int $userId): void
    {
        Database::execute('UPDATE notifications SET lu_le = NOW() WHERE utilisateur_id = :u AND lu_le IS NULL', ['u' => $userId]);
    }
}
