<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Models\Producer;

/**
 * Cycle de vie d'un compte producteur (RF-D2) :
 *   en_attente → valide | refuse     refuse → valide
 *   valide → suspendu                suspendu → valide (réactivation)
 */
final class ProducerModerationService
{
    public const ACTIONS = [
        'valider'   => ['from' => ['en_attente', 'refuse', 'suspendu'], 'to' => 'valide',   'motif' => false],
        'refuser'   => ['from' => ['en_attente'],                       'to' => 'refuse',   'motif' => true],
        'suspendre' => ['from' => ['valide'],                           'to' => 'suspendu', 'motif' => true],
    ];

    public function __construct(private ?Notifier $notifier = null)
    {
    }

    /** Règle pure (sans base) : retourne le nouveau statut ou lève ModerationException. */
    public static function resolve(string $action, string $current, ?string $motif): string
    {
        $rule = self::ACTIONS[$action] ?? throw new ModerationException('Action inconnue.');
        if (!in_array($current, $rule['from'], true)) {
            throw new ModerationException("Cette action n'est pas possible : le compte est déjà « " . str_replace('_', ' ', $current) . ' ».');
        }
        if ($rule['motif'] && ($motif === null || mb_strlen(trim($motif)) < 3)) {
            throw new ModerationException('Indiquez un motif (3 caractères minimum).');
        }
        return $rule['to'];
    }

    /** @return array<string,mixed> le producteur tel qu'il était avant l'action (nom, utilisateur_id…) */
    public function apply(int $producerId, string $action, int $adminId, ?string $motif): array
    {
        $producer = Producer::find($producerId) ?? throw new ModerationException('Producteur introuvable.');
        $motif = $motif === null ? null : trim($motif);
        $motif = ($motif === '') ? null : $motif;

        $to = self::resolve($action, $producer['statut_validation'], $motif);
        $rule = self::ACTIONS[$action];

        // Le UPDATE ne réussit que si le statut n'a pas bougé entre-temps (deux admins en même temps).
        if (!Producer::transition($producerId, $rule['from'], $to, $adminId, $rule['motif'] ? $motif : null)) {
            throw new ModerationException("Ce compte vient d'être modifié par un autre administrateur. Rechargez la page.");
        }

        Logger::info('producteur_statut', [
            'producteur' => $producerId, 'de' => $producer['statut_validation'], 'vers' => $to, 'admin' => $adminId,
        ]);
        $this->notify($producer, $to, $motif);
        return $producer;
    }

    private function notify(array $producer, string $to, ?string $motif): void
    {
        [$subject, $message] = match ($to) {
            'valide'   => ['Compte validé', 'Votre compte producteur AgroConnect est validé. Vous pouvez publier vos récoltes.'],
            'refuse'   => ['Inscription refusée', 'Votre inscription producteur a été refusée. Motif : ' . $motif],
            'suspendu' => ['Compte suspendu', 'Votre compte producteur est suspendu. Motif : ' . $motif],
        };
        try {
            ($this->notifier ?? NotifierFactory::make())->send((int) $producer['utilisateur_id'], $subject, $message);
        } catch (\Throwable $e) {
            // La décision est déjà enregistrée : un échec d'envoi ne doit pas l'annuler.
            Logger::error('notification_echec', ['erreur' => $e->getMessage()]);
        }
    }
}
