<?php
declare(strict_types=1);

namespace App\Services;

/** Envoi d'un message à un utilisateur. Implémentations : FakeNotifier (journal), puis SMS / WhatsApp. */
interface Notifier
{
    public function send(?int $userId, string $subject, string $message): void;
}
