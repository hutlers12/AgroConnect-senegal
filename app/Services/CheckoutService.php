<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, Logger};
use App\Models\{Checkout, Order, Payment, Product, Setting};

/**
 * Du panier à la commande payée.
 *   place()   crée les commandes et réserve le stock pendant quelques minutes
 *   confirm() paiement réussi : le stock est vendu, les producteurs sont prévenus
 *   close()   paiement échoué, annulé ou trop tardif : le stock redevient disponible, le panier est gardé
 */
final class CheckoutService
{
    /**
     * @param array{zone:array<string,mixed>, creneau_id:int, date_livraison:string, adresse:string, operateur:string, telephone:string, sous_total_attendu:int} $d données validées
     * @return string adresse de la page de paiement
     * @throws OrderException
     */
    public function place(int $userId, array $d): string
    {
        $provider = PaymentProviderFactory::make();
        // Un ancien paiement resté ouvert garderait le stock que l'acheteur veut commander maintenant.
        foreach (Checkout::pendingIds($userId) as $id) {
            $this->close($id, 'annule');
        }
        $payment = Database::transaction(function () use ($userId, $d, $provider): array {
            // Les verrous d'abord, avant toute lecture simple : la suite voit alors le stock et les prix à jour.
            // Verrou sur l'acheteur : une seule commande à la fois (double clic, deux onglets).
            Database::fetchOne('SELECT id FROM utilisateurs WHERE id = :u FOR UPDATE', ['u' => $userId]);
            Database::fetchAll(
                'SELECT p.id FROM produits p JOIN panier_lignes k ON k.produit_id = p.id WHERE k.utilisateur_id = :u ORDER BY p.id FOR UPDATE',
                ['u' => $userId]
            );
            if (Checkout::pendingIds($userId)) {
                throw new OrderException('Un paiement est déjà en cours pour ce panier. Ouvrez « Mes commandes » pour le terminer.');
            }
            $lines = Product::inCartOf($userId);
            $totals = CartService::totals($lines);
            if (!$lines) {
                throw new OrderException('Votre panier est vide.');
            }
            if ($totals['blocked']) {
                throw new OrderException("Un produit n'est plus disponible dans cette quantité. Vérifiez votre panier.");
            }
            $fee = (int) $d['zone']['tarif'];
            $total = $totals['subtotal'] + $fee;
            if ($totals['subtotal'] !== $d['sous_total_attendu']) {
                throw new OrderException('Un prix vient de changer. Vérifiez le nouveau total avant de payer.', 'total');
            }

            $checkout = Checkout::create($userId, $d, $totals['subtotal'], $fee, Setting::int('reservation_minutes', 15));
            $rate = Setting::commissionRate() ?? 0.0;
            foreach (OrderFlow::split($lines, $fee, $rate) as $producerId => $o) {
                Order::create($checkout, $userId, $producerId, $rate, $o);
            }
            foreach ($lines as $l) {
                Checkout::reserve($checkout, (int) $l['id'], (int) $l['quantite']);
            }
            $payment = [
                'checkout_id' => $checkout, 'reference' => 'AGC' . $checkout . '-' . bin2hex(random_bytes(6)),
                'montant' => $total, 'operateur' => $d['operateur'], 'telephone' => $d['telephone'],
            ];
            Payment::create($payment, $provider->name());
            return $payment;
        });

        try {
            $started = $provider->start($payment);
        } catch (\Throwable $e) {
            Logger::error('paiement_ouverture', ['checkout' => $payment['checkout_id'], 'erreur' => $e->getMessage()]);
            $this->close($payment['checkout_id'], 'echoue');
            throw new OrderException("Le paiement n'a pas pu s'ouvrir. Réessayez dans un instant : votre panier est gardé.");
        }
        Payment::started($payment['reference'], $started['reference']);
        return $started['url'];
    }

    /** Paiement réussi. Peut être appelé plusieurs fois sans risque : seul le premier appel compte. */
    public function confirm(int $checkoutId): bool
    {
        $done = Database::transaction(function () use ($checkoutId): bool {
            $checkout = Checkout::lock($checkoutId);
            if ($checkout === null || $checkout['statut'] !== 'en_attente_paiement') {
                return false;
            }
            if (strtotime($checkout['expire_le']) < time()) {
                $this->close($checkoutId, 'expire');
                return false;
            }
            foreach (Checkout::reservations($checkoutId) as $r) {
                Checkout::sell((int) $r['produit_id'], (int) $r['quantite']);
                Product::recordHistory((int) $r['produit_id'], null, 'vente');
                Database::execute('DELETE FROM panier_lignes WHERE utilisateur_id = :u AND produit_id = :p', ['u' => $checkout['acheteur_id'], 'p' => $r['produit_id']]);
            }
            Checkout::finish($checkoutId, 'paye', 'confirmee', 'reussi');
            Order::changeByCheckout($checkoutId, 'payee');
            return true;
        });
        if ($done) {
            $this->announce($checkoutId);
        }
        return $done;
    }

    /** @param 'echoue'|'annule'|'expire' $status */
    public function close(int $checkoutId, string $status): bool
    {
        return Database::transaction(function () use ($checkoutId, $status): bool {
            $checkout = Checkout::lock($checkoutId);
            if ($checkout === null || $checkout['statut'] !== 'en_attente_paiement') {
                return false;
            }
            foreach (Checkout::reservations($checkoutId) as $r) {
                Checkout::release((int) $r['produit_id'], (int) $r['quantite']);
            }
            Checkout::finish($checkoutId, $status, 'liberee', $status === 'expire' ? 'expire' : 'echoue');
            Order::changeByCheckout($checkoutId, 'annulee');
            return true;
        });
    }

    /** Rend le stock des paiements abandonnés. Appelé à chaque page d'un espace : aucune tâche planifiée à installer. */
    public function releaseExpired(): void
    {
        foreach (Checkout::expiredIds() as $id) {
            $this->close($id, 'expire');
        }
    }

    private function announce(int $checkoutId): void
    {
        foreach (Order::ofCheckout($checkoutId) as $o) {
            $ref = Order::reference((int) $o['id']);
            Notify::user((int) $o['producteur_utilisateur_id'], 'Nouvelle commande', "Commande $ref payée : " . format_fcfa((int) $o['sous_total']) . '. Ouvrez « Commandes » pour la préparer.');
            Notify::user((int) $o['acheteur_id'], 'Commande payée', "Votre commande $ref est payée. " . $o['producteur'] . ' va la préparer.');
        }
    }
}
