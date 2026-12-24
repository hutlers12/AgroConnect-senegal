<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Numéros mobiles sénégalais.
 * Forme canonique stockée en base : 9 chiffres (ex. 771234567).
 * Préfixes acceptés : 70, 75, 76, 77, 78.
 */
final class Phone
{
    /** Retourne la forme canonique ou null si le numéro est invalide. */
    public static function normalize(string $input): ?string
    {
        $s = preg_replace('/[\s.\-()]/', '', trim($input)) ?? '';

        if (str_starts_with($s, '+221')) {
            $s = substr($s, 4);
        } elseif (str_starts_with($s, '00221')) {
            $s = substr($s, 5);
        } elseif (strlen($s) === 12 && str_starts_with($s, '221')) {
            $s = substr($s, 3);
        }

        return preg_match('/^(70|75|76|77|78)[0-9]{7}$/', $s) === 1 ? $s : null;
    }

    /** 771234567 → "77 123 45 67" */
    public static function format(string $canonical): string
    {
        if (strlen($canonical) !== 9) {
            return $canonical;
        }
        return substr($canonical, 0, 2) . ' ' . substr($canonical, 2, 3) . ' '
            . substr($canonical, 5, 2) . ' ' . substr($canonical, 7, 2);
    }

    /** 771234567 → "+221771234567" (pour les API de paiement et de notification). */
    public static function international(string $canonical): string
    {
        return '+221' . $canonical;
    }
}
