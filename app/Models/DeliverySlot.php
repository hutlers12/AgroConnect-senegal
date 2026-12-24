<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class DeliverySlot
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM creneaux_livraison ORDER BY heure_debut, heure_fin');
    }

    /** @return list<array<string,mixed>> créneaux proposés aux acheteurs */
    public static function active(): array
    {
        return Database::fetchAll('SELECT id, libelle FROM creneaux_livraison WHERE actif = 1 ORDER BY heure_debut, heure_fin');
    }

    /** « 08:00 », « 11:00 » → « 8h – 11h » ; « 14:30 » → « 14h30 ». */
    public static function label(string $start, string $end): string
    {
        return self::hour($start) . ' – ' . self::hour($end);
    }

    private static function hour(string $time): string
    {
        [$h, $m] = array_pad(explode(':', $time), 2, '00');
        return ((int) $h) . 'h' . ($m === '00' ? '' : $m);
    }

    public static function create(string $start, string $end): int
    {
        Database::execute(
            'INSERT INTO creneaux_livraison (libelle, heure_debut, heure_fin) VALUES (:l, :d, :f)',
            ['l' => self::label($start, $end), 'd' => $start . ':00', 'f' => $end . ':00']
        );
        return Database::lastId();
    }

    public static function setActive(int $id, bool $active): bool
    {
        Database::execute('UPDATE creneaux_livraison SET actif = :a WHERE id = :id', ['a' => $active ? 1 : 0, 'id' => $id]);
        return Database::fetchOne('SELECT 1 AS x FROM creneaux_livraison WHERE id = :id', ['id' => $id]) !== null;
    }
}
