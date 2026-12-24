<?php
declare(strict_types=1);

namespace App\Core;

/** Règles simples, pensées pour des utilisateurs peu habitués au numérique : 8 caractères minimum, sans symboles imposés. */
final class PasswordPolicy
{
    private const COMMON = [
        '12345678', '123456789', '1234567890', '87654321', 'password', 'motdepasse',
        'azertyuiop', 'azerty123', 'qwertyuiop', 'senegal123', 'agroconnect', 'bonjour123',
    ];

    /** Retourne un message d'erreur, ou null si le mot de passe est acceptable. */
    public static function check(string $password, string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $password) ?? '';
        if ($phone !== '' && str_contains($digits, $phone)) {
            return 'Le mot de passe ne doit pas contenir votre numéro de téléphone.';
        }
        if (count(array_unique(mb_str_split($password))) <= 2) {
            return 'Choisissez un mot de passe plus varié.';
        }
        if (in_array(mb_strtolower($password), self::COMMON, true)) {
            return 'Ce mot de passe est trop courant. Choisissez-en un autre.';
        }
        return null;
    }
}
