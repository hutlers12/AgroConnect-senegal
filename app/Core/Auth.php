<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    public static function login(array $user): void
    {
        Session::regenerate();   // anti fixation de session
        Csrf::reset();           // nouveau jeton CSRF
        Session::set('user', self::snapshot($user));
    }

    public static function logout(): void
    {
        Session::destroy();
        Csrf::reset();
    }

    public static function check(): bool
    {
        return Session::has('user');
    }

    /** @return array{id:int,nom:string,role:string,telephone:string, photo:?string}|null */
    public static function user(): ?array
    {
        return Session::get('user');
    }

    public static function id(): ?int
    {
        return self::user()['id'] ?? null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    /**
     * Relit l'utilisateur en base à chaque requête protégée : un compte suspendu
     * ou dont le rôle a changé est pris en compte immédiatement.
     */
    public static function refresh(): bool
    {
        $id = self::id();
        if ($id === null) {
            return false;
        }
        $user = User::find($id);
        if ($user === null || $user['statut'] !== 'actif') {
            self::logout();
            return false;
        }
        Session::set('user', self::snapshot($user));
        return true;
    }

    public static function homePath(): string
    {
        return match (self::role()) {
            'admin'      => '/admin',
            'producteur' => '/producteur',
            'acheteur'   => '/acheteur',
            default      => '/',
        };
    }

    private static function snapshot(array $user): array
    {
        return [
            'id'        => (int) $user['id'],
            'nom'       => (string) $user['nom'],
            'role'      => (string) $user['role'],
            'telephone' => (string) $user['telephone'],
            'photo'     => $user['photo'] ?? null,
        ];
    }
}
