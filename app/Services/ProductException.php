<?php
declare(strict_types=1);

namespace App\Services;

/** Erreur « métier » dont le message peut être montré tel quel au producteur, sous le champ indiqué. */
final class ProductException extends \RuntimeException
{
    public function __construct(string $message, public readonly string $field = '')
    {
        parent::__construct($message);
    }
}
