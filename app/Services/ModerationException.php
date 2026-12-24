<?php
declare(strict_types=1);

namespace App\Services;

/** Erreur « métier » dont le message peut être montré tel quel à l'administrateur. */
final class ModerationException extends \RuntimeException
{
}
