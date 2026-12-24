<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class User
{
    public static function find(int $id): ?array
    {
        return Database::fetchOne('SELECT * FROM utilisateurs WHERE id = :id', ['id' => $id]);
    }

    /** $phone doit être au format canonique (9 chiffres, voir Phone::normalize). */
    public static function findByPhone(string $phone): ?array
    {
        return Database::fetchOne('SELECT * FROM utilisateurs WHERE telephone = :t', ['t' => $phone]);
    }

    public static function create(string $nom, string $phone, string $hash, string $role): int
    {
        Database::execute(
            'INSERT INTO utilisateurs (nom, telephone, mot_de_passe_hash, role) VALUES (:n, :t, :h, :r)',
            ['n' => $nom, 't' => $phone, 'h' => $hash, 'r' => $role]
        );
        return Database::lastId();
    }

    public static function updateProfile(int $id, string $nom, ?string $photo): void
    {
        Database::execute('UPDATE utilisateurs SET nom = :n, photo = :p WHERE id = :id', ['n' => $nom, 'p' => $photo, 'id' => $id]);
    }

    public static function updatePasswordHash(int $id, string $hash): void
    {
        Database::execute('UPDATE utilisateurs SET mot_de_passe_hash = :h WHERE id = :id', ['h' => $hash, 'id' => $id]);
    }
}
