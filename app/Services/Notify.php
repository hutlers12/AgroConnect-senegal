<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, Logger};

/** Envoie une notification sans jamais bloquer l'action déjà enregistrée. */
final class Notify
{
    public static function user(int $userId, string $subject, string $message): void
    {
        try {
            NotifierFactory::make()->send($userId, $subject, $message);
        } catch (\Throwable $e) {
            Logger::error('notification_echec', ['erreur' => $e->getMessage()]);
        }
    }

    public static function admins(string $subject, string $message): void
    {
        foreach (Database::fetchAll("SELECT id FROM utilisateurs WHERE role = 'admin' AND statut = 'actif'") as $a) {
            self::user((int) $a['id'], $subject, $message);
        }
    }
}
