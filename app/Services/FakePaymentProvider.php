<?php
declare(strict_types=1);

namespace App\Services;

/** Simulation : l'acheteur choisit lui-même le résultat du paiement. Aucun argent ne circule. */
final class FakePaymentProvider implements PaymentProvider
{
    public function name(): string
    {
        return 'fake';
    }

    public function start(array $payment): array
    {
        return ['url' => '/acheteur/paiement/' . $payment['checkout_id'], 'reference' => 'SIM-' . $payment['reference']];
    }
}
