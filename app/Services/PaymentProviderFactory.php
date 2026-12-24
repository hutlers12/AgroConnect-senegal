<?php
declare(strict_types=1);

namespace App\Services;

final class PaymentProviderFactory
{
    /**
     * Le fournisseur actif se choisit dans .env (PAYMENT_PROVIDER=fake).
     * @throws OrderException en production avec la simulation : sinon on commanderait sans payer.
     */
    public static function make(): PaymentProvider
    {
        $name = (string) env('PAYMENT_PROVIDER', 'fake');
        if ($name === 'fake' && config('app.env') === 'production') {
            throw new OrderException("Le paiement n'est pas encore ouvert. Votre panier est gardé.");
        }
        return match ($name) {
            'fake'  => new FakePaymentProvider(),
            default => throw new \RuntimeException("Fournisseur de paiement inconnu : $name"),
        };
    }
}
