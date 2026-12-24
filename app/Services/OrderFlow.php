<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Vie d'une commande (règles pures, sans base) :
 *   payee → confirmee → prete → remise_livreur → livree
 * Un litige peut s'ouvrir à chacune de ces étapes ; il se termine par un remboursement ou par la reprise de la commande.
 */
final class OrderFlow
{
    public const STEPS = ['payee', 'confirmee', 'prete', 'remise_livreur', 'livree'];
    /** Nombre de jours après la livraison pour signaler un problème. */
    public const DISPUTE_DAYS = 7;

    /** action => [état de départ, état d'arrivée, rôles, bouton] */
    public const ACTIONS = [
        'confirmer' => ['payee', 'confirmee', ['producteur'], 'Accepter la commande'],
        'preparer'  => ['confirmee', 'prete', ['producteur'], 'La commande est prête'],
        'remettre'  => ['prete', 'remise_livreur', ['producteur'], 'Remise au livreur'],
        'recevoir'  => ['remise_livreur', 'livree', ['acheteur', 'admin'], "J'ai reçu ma commande"],
    ];

    /** @throws OrderException */
    public static function next(string $action, string $current, string $role): string
    {
        [$from, $to, $roles] = self::ACTIONS[$action] ?? throw new OrderException('Action inconnue.');
        if (!in_array($role, $roles, true)) {
            throw new OrderException("Vous ne pouvez pas faire cette action.");
        }
        if ($current !== $from) {
            throw new OrderException('Cette commande a déjà changé d\'état. Voici sa situation actuelle.');
        }
        return $to;
    }

    /** Action proposée à ce rôle dans cet état, ou null. */
    public static function actionFor(string $status, string $role): ?string
    {
        foreach (self::ACTIONS as $action => [$from, , $roles]) {
            if ($from === $status && in_array($role, $roles, true)) {
                return $action;
            }
        }
        return null;
    }

    /** Un litige est possible jusqu'à 7 jours après la livraison, tant que le producteur n'a pas reçu l'argent. */
    public static function canDispute(string $status, ?string $deliveredAt, bool $paidOut): bool
    {
        if (!in_array($status, self::STEPS, true) || $paidOut) {
            return false;
        }
        return $status !== 'livree' || $deliveredAt === null || strtotime($deliveredAt) >= strtotime('-' . self::DISPUTE_DAYS . ' days');
    }

    /** Commission sur les produits seulement, jamais sur la livraison. */
    public static function commission(int $subtotal, float $rate): int
    {
        return (int) round($subtotal * $rate / 100);
    }

    /**
     * Répartit le panier : une commande par producteur, la livraison sur la première seulement (RG2).
     * @param list<array<string,mixed>> $lines producteur_id, quantite, prix_unitaire
     * @return array<int, array{lines:list<array<string,mixed>>, sous_total:int, frais:int, commission:int, net:int}>
     */
    public static function split(array $lines, int $fee, float $rate): array
    {
        $orders = [];
        foreach ($lines as $l) {
            $id = (int) $l['producteur_id'];
            $orders[$id] ??= ['lines' => [], 'sous_total' => 0, 'frais' => $orders === [] ? $fee : 0];
            $orders[$id]['lines'][] = $l;
            $orders[$id]['sous_total'] += (int) $l['quantite'] * (int) $l['prix_unitaire'];
        }
        foreach ($orders as &$o) {
            $o['commission'] = self::commission($o['sous_total'], $rate);
            $o['net'] = $o['sous_total'] - $o['commission'];
        }
        return $orders;
    }

    /**
     * Jours de livraison proposés : à partir de demain, ou du jour où tous les produits sont disponibles.
     * @param list<string> $availability dates AAAA-MM-JJ
     * @return list<string>
     */
    public static function deliveryDays(array $availability, int $count, string $today): array
    {
        $first = max(date('Y-m-d', strtotime($today . ' +1 day')), ...($availability ?: [$today]));
        $days = [];
        for ($i = 0; $i < max(1, $count); $i++) {
            $days[] = date('Y-m-d', strtotime("$first +$i days"));
        }
        return $days;
    }
}
