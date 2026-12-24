<?php
declare(strict_types=1);

namespace App\Services;

final class NotifierFactory
{
    /** Le canal actif se choisit dans .env (NOTIFIER=fake). */
    public static function make(): Notifier
    {
        $name = (string) env('NOTIFIER', 'fake');
        return match ($name) {
            'fake'  => new FakeNotifier(),
            default => throw new \RuntimeException("Notifier inconnu : $name"),
        };
    }
}
