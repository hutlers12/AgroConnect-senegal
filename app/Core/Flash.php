<?php
declare(strict_types=1);

namespace App\Core;

/** Messages à usage unique, anciennes valeurs de formulaire et erreurs de validation. */
final class Flash
{
    private static array $old = [];
    private static array $errors = [];

    /** À appeler une fois par requête, juste après le démarrage de la session. */
    public static function boot(): void
    {
        self::$old = (array) Session::pull('_old', []);
        self::$errors = (array) Session::pull('_errors', []);
    }

    public static function add(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type:string,message:string}> */
    public static function pull(): array
    {
        return (array) Session::pull('_flash', []);
    }

    /** Conserve la saisie pour réafficher le formulaire. Les mots de passe sont exclus. */
    public static function withInput(array $input): void
    {
        foreach (array_keys($input) as $key) {
            if (stripos((string) $key, 'passe') !== false || stripos((string) $key, 'password') !== false || $key === '_csrf') {
                unset($input[$key]);
            }
        }
        Session::set('_old', $input);
    }

    public static function withErrors(array $errors): void
    {
        Session::set('_errors', $errors);
    }

    public static function old(string $key, string $default = ''): string
    {
        return (string) (self::$old[$key] ?? $default);
    }

    public static function error(string $field): ?string
    {
        return self::$errors[$field] ?? null;
    }
}
