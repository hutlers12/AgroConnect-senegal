<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Écrit le message dans la table `notifications` (canal « log ») au lieu de l'envoyer. */
final class FakeNotifier implements Notifier
{
    public function send(?int $userId, string $subject, string $message): void
    {
        Database::execute(
            "INSERT INTO notifications (utilisateur_id, canal, sujet, message, statut) VALUES (:u, 'log', :s, :m, 'envoye')",
            ['u' => $userId, 's' => mb_substr($subject, 0, 120), 'm' => $message]
        );
    }
}
