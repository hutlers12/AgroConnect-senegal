<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, HttpException, Logger};
use App\Models\{Checkout, Dispute, Order, Payment, Payout, Product, Review};

/** Suivi d'une commande payée : étapes, réception, avis, litige, remboursement, argent à reverser. */
final class OrderService
{
    private const NEWS = [
        'confirmee'      => ['Commande acceptée', 'Le producteur prépare votre commande %s.'],
        'prete'          => ['Commande prête', 'Votre commande %s est prête. Elle part bientôt en livraison.'],
        'remise_livreur' => ['Commande en livraison', 'Votre commande %s est chez le livreur. Confirmez la réception quand vous l\'avez.'],
    ];

    /**
     * @param int $ownerId identifiant du producteur ou de l'acheteur ; ignoré pour un administrateur
     * @throws OrderException
     */
    public function advance(int $orderId, string $action, string $role, int $ownerId, int $userId): void
    {
        [$order, $to] = Database::transaction(function () use ($orderId, $action, $role, $ownerId, $userId): array {
            $order = $this->owned($orderId, $role, $ownerId);
            $to = OrderFlow::next($action, $order['statut'], $role);
            Order::change($order, $to, $userId);
            if ($to === 'livree') {
                Payout::open($order);
            }
            return [$order, $to];
        });
        $ref = Order::reference($orderId);
        if ($to === 'livree') {
            Notify::user((int) $order['producteur_utilisateur_id'], 'Commande livrée', "La commande $ref est livrée. " . format_fcfa((int) $order['net_producteur']) . ' à recevoir.');
            if ($role === 'admin') {
                Notify::user((int) $order['acheteur_id'], 'Commande livrée', "AgroConnect a enregistré la livraison de votre commande $ref. Un problème ? Signalez-le depuis la commande.");
            }
        } else {
            [$subject, $message] = self::NEWS[$to];
            Notify::user((int) $order['acheteur_id'], $subject, sprintf($message, $ref));
        }
    }

    /** @throws OrderException */
    public function review(int $orderId, int $userId, int $note, ?string $comment): void
    {
        $order = Database::transaction(function () use ($orderId, $userId, $note, $comment): array {
            $order = $this->owned($orderId, 'acheteur', $userId);
            if ($order['statut'] !== 'livree' || Review::find($orderId) !== null) {
                throw new OrderException('Vous pouvez donner un seul avis, après la livraison.');
            }
            Review::create($order, $note, $comment);
            return $order;
        });
        Notify::user((int) $order['producteur_utilisateur_id'], 'Nouvel avis', 'Vous avez reçu la note de ' . $note . ' sur 5 pour la commande ' . Order::reference($orderId) . '.');
    }

    /** @throws OrderException */
    public function dispute(int $orderId, string $role, int $ownerId, int $userId, string $reason): void
    {
        $order = Database::transaction(function () use ($orderId, $role, $ownerId, $userId, $reason): array {
            $order = $this->owned($orderId, $role, $ownerId);
            if (!OrderFlow::canDispute($order['statut'], Order::deliveredAt($orderId), Payout::isPaid($orderId))) {
                throw new OrderException("Il n'est plus possible de signaler un problème sur cette commande.");
            }
            Dispute::open($orderId, $userId, $reason);
            Order::change($order, 'litige', $userId);
            return $order;
        });
        $ref = Order::reference($orderId);
        $other = $role === 'acheteur' ? (int) $order['producteur_utilisateur_id'] : (int) $order['acheteur_id'];
        Notify::user($other, 'Problème signalé', "Un problème est signalé sur la commande $ref. AgroConnect va l'examiner.");
        Notify::admins('Litige à traiter', "Un problème est signalé sur la commande $ref.");
    }

    /** Litige clos sans remboursement : la commande reprend là où elle était. @throws OrderException */
    public function resume(int $orderId, int $adminId, string $resolution): void
    {
        $order = Database::transaction(function () use ($orderId, $adminId, $resolution): array {
            $order = $this->owned($orderId, 'admin', 0);
            if ($order['statut'] !== 'litige') {
                throw new OrderException("Cette commande n'est plus en litige.");
            }
            Dispute::close($orderId, $adminId, 'rejete', $resolution);
            Order::change($order, Order::statusBeforeDispute($orderId), $adminId, $resolution);
            return $order;
        });
        $this->tellBoth($order, 'Litige terminé', 'La commande ' . Order::reference($orderId) . ' reprend. Décision : ' . $resolution);
    }

    /**
     * Annule la commande et enregistre le remboursement. Les frais de livraison sont rendus avec la dernière
     * commande du panier annulée : tant qu'une autre est livrée, la livraison reste due.
     * @return int montant remboursé
     * @throws OrderException
     */
    public function refund(int $orderId, int $adminId, string $reason): int
    {
        $checkoutId = (int) (Order::find($orderId)['checkout_id'] ?? throw new HttpException(404));
        [$order, $amount] = Database::transaction(function () use ($orderId, $checkoutId, $adminId, $reason): array {
            $checkout = Checkout::lock($checkoutId);
            $order = $this->owned($orderId, 'admin', 0);
            if (!in_array($order['statut'], [...OrderFlow::STEPS, 'litige'], true)) {
                throw new OrderException('Cette commande ne peut pas être remboursée.');
            }
            if (Payout::isPaid($orderId)) {
                throw new OrderException("Le producteur a déjà reçu l'argent de cette commande.");
            }
            $payment = Payment::successful($checkoutId) ?? throw new OrderException('Aucun paiement réussi pour cette commande.');
            $before = $order['statut'] === 'litige' ? Order::statusBeforeDispute($orderId) : $order['statut'];

            if ($order['statut'] === 'litige') {
                Dispute::close($orderId, $adminId, 'resolu', $reason);
            }
            Order::change($order, 'annulee', $adminId, $reason);
            Payout::cancel($orderId);
            // La récolte n'est pas encore partie : elle redevient disponible.
            if (in_array($before, ['payee', 'confirmee', 'prete'], true)) {
                foreach (Order::lines($orderId) as $l) {
                    Database::execute('UPDATE produits SET quantite_disponible = quantite_disponible + :q WHERE id = :p', ['q' => $l['quantite'], 'p' => $l['produit_id']]);
                    Product::recordHistory((int) $l['produit_id'], $adminId, 'retour');
                }
            }
            $amount = (int) $order['sous_total'] + (Order::activeInCheckout($checkoutId) === 0 ? (int) $checkout['frais_livraison'] : 0);
            Payment::refund($orderId, (int) $payment['id'], $amount, $reason, $adminId);
            return [$order, $amount];
        });
        Logger::info('remboursement', ['commande' => $orderId, 'montant' => $amount, 'admin' => $adminId]);
        $this->tellBoth($order, 'Commande annulée', 'La commande ' . Order::reference($orderId) . ' est annulée et ' . format_fcfa($amount) . " sont remboursés à l'acheteur. Motif : " . $reason);
        return $amount;
    }

    /** L'administrateur a envoyé au producteur tout ce qui lui est dû. @throws OrderException */
    public function payOut(int $producerId, int $expected, string $reference): void
    {
        $userId = Database::transaction(function () use ($producerId, $expected, $reference): int {
            $due = Payout::lockDue($producerId);
            if (!$due || array_sum(array_column($due, 'montant')) !== $expected) {
                throw new OrderException('Le montant à reverser a changé. Vérifiez-le avant de continuer.');
            }
            Payout::markPaid(array_map('intval', array_column($due, 'id')), $reference);
            return (int) $due[0]['utilisateur_id'];
        });
        Logger::info('reversement', ['producteur' => $producerId, 'montant' => $expected, 'reference' => $reference]);
        Notify::user($userId, 'Argent envoyé', format_fcfa($expected) . " vous ont été envoyés. Référence : $reference.");
    }

    private function owned(int $orderId, string $role, int $ownerId): array
    {
        $order = Order::lock($orderId);
        $ok = $order !== null && match ($role) {
            'acheteur'   => (int) $order['acheteur_id'] === $ownerId,
            'producteur' => (int) $order['producteur_id'] === $ownerId,
            'admin'      => true,
            default      => false,
        };
        return $ok ? $order : throw new HttpException(404);
    }

    private function tellBoth(array $order, string $subject, string $message): void
    {
        Notify::user((int) $order['acheteur_id'], $subject, $message);
        Notify::user((int) $order['producteur_utilisateur_id'], $subject, $message);
    }
}
