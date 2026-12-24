<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\{Producer, User};

/** Création des comptes. Le rôle est imposé ici, jamais lu dans la requête. */
final class RegistrationService
{
    /** @throws PhoneAlreadyUsedException */
    public function registerBuyer(string $nom, string $phone, string $password): array
    {
        return $this->createUser($nom, $phone, $password, 'acheteur');
    }

    /**
     * Compte + fiche producteur dans une seule transaction.
     * La fiche naît « en_attente » : l'administrateur doit la valider (RF-P2).
     *
     * @throws PhoneAlreadyUsedException
     */
    public function registerProducer(string $nom, string $phone, string $password, string $region, string $commune, ?string $village, string $cultures): array
    {
        return Database::transaction(function () use ($nom, $phone, $password, $region, $commune, $village, $cultures): array {
            $user = $this->createUser($nom, $phone, $password, 'producteur');
            Producer::create((int) $user['id'], $region, $commune, $village, $cultures);
            return $user;
        });
    }

    private function createUser(string $nom, string $phone, string $password, string $role): array
    {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        try {
            $id = User::create($nom, $phone, $hash, $role);
        } catch (\PDOException $e) {
            // 1062 = doublon sur la clé unique du téléphone (couvre aussi deux inscriptions simultanées)
            if (Database::isDuplicateKey($e)) {
                throw new PhoneAlreadyUsedException('Téléphone déjà utilisé', 0, $e);
            }
            throw $e;
        }
        return User::find($id) ?? throw new \RuntimeException('Compte introuvable après création');
    }
}
