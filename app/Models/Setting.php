<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Setting
{
    /** Commission de la plateforme en %, ou null si elle n'est pas réglée. */
    public static function commissionRate(): ?float
    {
        $row = Database::fetchOne("SELECT valeur FROM parametres WHERE cle = 'taux_commission'");
        return $row !== null && is_numeric($row['valeur']) ? (float) $row['valeur'] : null;
    }

    public static function int(string $key, int $default): int
    {
        $row = Database::fetchOne('SELECT valeur FROM parametres WHERE cle = :c', ['c' => $key]);
        return $row !== null && is_numeric($row['valeur']) ? (int) $row['valeur'] : $default;
    }

    public static function set(string $key, string $value): void
    {
        Database::execute(
            'INSERT INTO parametres (cle, valeur) VALUES (:c, :v1) ON DUPLICATE KEY UPDATE valeur = :v2',
            ['c' => $key, 'v1' => $value, 'v2' => $value]
        );
    }
}
