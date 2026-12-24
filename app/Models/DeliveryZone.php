<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class DeliveryZone
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM zones_livraison ORDER BY nom');
    }

    /** @return list<array<string,mixed>> zones proposées aux acheteurs */
    public static function active(): array
    {
        return Database::fetchAll('SELECT id, nom, tarif FROM zones_livraison WHERE actif = 1 ORDER BY nom');
    }

    public static function create(string $nom, int $tarif): int
    {
        Database::execute('INSERT INTO zones_livraison (nom, tarif) VALUES (:n, :t)', ['n' => $nom, 't' => $tarif]);
        return Database::lastId();
    }

    public static function update(int $id, string $nom, int $tarif): bool
    {
        Database::execute('UPDATE zones_livraison SET nom = :n, tarif = :t WHERE id = :id', ['n' => $nom, 't' => $tarif, 'id' => $id]);
        return self::exists($id);
    }

    public static function setActive(int $id, bool $active): bool
    {
        Database::execute('UPDATE zones_livraison SET actif = :a WHERE id = :id', ['a' => $active ? 1 : 0, 'id' => $id]);
        return self::exists($id);
    }

    public static function exists(int $id): bool
    {
        return Database::fetchOne('SELECT 1 AS x FROM zones_livraison WHERE id = :id', ['id' => $id]) !== null;
    }
}
