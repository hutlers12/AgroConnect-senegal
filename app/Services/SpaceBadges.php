<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\{Cart, Dispute, Message, Notification, Order, Producer};

/** Compteurs affichés dans le menu de chaque espace : adresse => nombre. */
final class SpaceBadges
{
    /** @return array<string,int> */
    public static function for(string $role, int $userId): array
    {
        return match ($role) {
            'admin'    => [
                '/admin/producteurs' => Producer::countsByStatus()['en_attente'],
                '/admin/litiges'     => Dispute::countOpen(),
            ],
            'acheteur' => [
                '/acheteur/panier'        => Cart::count($userId),
                '/acheteur/commandes'     => Order::buyerSummary($userId)['en_cours'],
                '/acheteur/notifications' => Notification::countUnread($userId),
                '/acheteur/messages'      => Message::unreadForBuyer($userId),
            ],
            'producteur' => self::producer($userId),
            default    => [],
        };
    }

    /** @return array<string,int> */
    private static function producer(int $userId): array
    {
        $id = (int) (Producer::findByUserId($userId)['id'] ?? 0);
        return [
            '/producteur/commandes' => Order::producerSummary($id)['a_preparer'],
            '/producteur/messages'  => Message::unreadForProducer($id, $userId),
        ];
    }
}
