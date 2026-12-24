<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    /** @return list<array<string,mixed>> avec le nombre de produits de chaque catégorie */
    public static function all(): array
    {
        return Database::fetchAll(
            "SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id AND p.statut <> 'supprime') AS nb_produits
             FROM categories c ORDER BY c.ordre, c.nom"
        );
    }

    /** @return list<array<string,mixed>> catégories actives, plus celle déjà choisie même si elle est désactivée */
    public static function choices(?int $current = null): array
    {
        return Database::fetchAll('SELECT id, nom FROM categories WHERE actif = 1 OR id = :c ORDER BY ordre, nom', ['c' => $current ?? 0]);
    }

    public static function create(string $nom, int $ordre): int
    {
        Database::execute('INSERT INTO categories (nom, ordre) VALUES (:n, :o)', ['n' => $nom, 'o' => $ordre]);
        return Database::lastId();
    }

    public static function update(int $id, string $nom, int $ordre): bool
    {
        Database::execute('UPDATE categories SET nom = :n, ordre = :o WHERE id = :id', ['n' => $nom, 'o' => $ordre, 'id' => $id]);
        return self::exists($id);
    }

    public static function setActive(int $id, bool $active): bool
    {
        Database::execute('UPDATE categories SET actif = :a WHERE id = :id', ['a' => $active ? 1 : 0, 'id' => $id]);
        return self::exists($id);
    }

    public static function exists(int $id): bool
    {
        return Database::fetchOne('SELECT 1 AS x FROM categories WHERE id = :id', ['id' => $id]) !== null;
    }
}
