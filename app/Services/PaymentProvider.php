<?php
declare(strict_types=1);

namespace App\Services;

/** Paiement mobile. Implémentations : FakePaymentProvider (simulation), puis Wave, Orange Money, Free Money. */
interface PaymentProvider
{
    /** Nom enregistré dans paiements.fournisseur. */
    public function name(): string;

    /**
     * Ouvre le paiement chez l'opérateur.
     * @param array{checkout_id:int, reference:string, montant:int, operateur:string, telephone:string} $payment
     * @return array{url:string, reference:?string} adresse où envoyer l'acheteur, et référence de l'opérateur
     */
    public function start(array $payment): array;
}
