<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Models\Message;

final class MessageService
{
    /** @return string|null message d'erreur, ou null si le message est envoyé */
    public function send(int $buyerId, int $producerId, int $authorId, string $text): ?string
    {
        $v = Validator::make(['texte' => $text], ['texte' => 'required|max:1000'], ['texte' => 'Le message']);
        if ($v->fails()) {
            return $v->errors()['texte'];
        }
        if (Message::sentLastHour($authorId) >= Message::PER_HOUR) {
            return 'Vous avez envoyé beaucoup de messages. Réessayez dans une heure.';
        }
        Message::send($buyerId, $producerId, $authorId, $v->validated()['texte']);
        return null;
    }
}
