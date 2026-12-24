<?php
declare(strict_types=1);

namespace App\Services;

/** Erreur « métier » sur une commande ou un paiement, dont le message peut être montré tel quel. */
final class OrderException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $field = '')
    {
        parent::__construct($message);
    }
}
