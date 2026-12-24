<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Database, HttpException};
use App\Models\Product;

/** Publication et gestion des récoltes. Chaque action vérifie que le produit appartient au producteur. */
final class ProductService
{
    public function __construct(private ProductPhotoService $photos = new ProductPhotoService())
    {
    }

    /**
     * @param array<string,mixed> $data données validées
     * @param array<string,mixed>|null $file entrée de $_FILES
     * @throws ProductException
     */
    public function publish(int $producerId, int $userId, array $data, ?array $file): int
    {
        $photo = $this->photos->store($file);
        try {
            return Database::transaction(function () use ($producerId, $userId, $data, $photo): int {
                $id = Product::create($producerId, ['photo' => $photo] + $data);
                Product::recordHistory($id, $userId, 'publication');
                return $id;
            });
        } catch (\Throwable $e) {
            $this->photos->delete($photo);
            throw $e;
        }
    }

    /** @throws ProductException */
    public function update(int $id, int $producerId, int $userId, array $data, ?array $file): void
    {
        $photo = $this->photos->store($file);
        try {
            $oldPhoto = Database::transaction(function () use ($id, $producerId, $userId, $data, $photo): ?string {
                $product = $this->editable($id, $producerId);
                if ($data['quantite_disponible'] < (int) $product['quantite_reservee']) {
                    throw new ProductException(
                        'Des acheteurs ont déjà réservé ' . (int) $product['quantite_reservee'] . ' ' . $product['unite'] . ' : indiquez au moins cette quantité.',
                        'quantite_disponible'
                    );
                }
                // Une vente a eu lieu pendant que le formulaire était ouvert : ne pas remettre l'ancien stock.
                if (isset($data['stock_vu']) && (int) $data['stock_vu'] !== (int) $product['quantite_disponible']) {
                    throw new ProductException(
                        'Votre stock a changé entre-temps : il reste ' . (int) $product['quantite_disponible'] . ' ' . $product['unite'] . '. Vérifiez la quantité.',
                        'quantite_disponible'
                    );
                }
                Product::update($id, ['photo' => $photo ?? $product['photo']] + $data);
                Product::recordHistory($id, $userId, 'modification');
                return $product['photo'];
            });
        } catch (\Throwable $e) {
            $this->photos->delete($photo);
            throw $e;
        }
        if ($photo !== null) {
            $this->photos->delete($oldPhoto);
        }
    }

    /** @throws ProductException */
    public function setOnline(int $id, int $producerId, int $userId, bool $online): void
    {
        Database::transaction(function () use ($id, $producerId, $userId, $online): void {
            $product = $this->editable($id, $producerId);
            $status = $online ? 'actif' : 'hors_ligne';
            if ($product['statut'] !== $status) {
                Product::setStatus($id, $status);
                Product::recordHistory($id, $userId, $online ? 'en_ligne' : 'hors_ligne');
            }
        });
    }

    /** Suppression logique : les anciennes commandes gardent leur produit. */
    public function delete(int $id, int $producerId, int $userId): void
    {
        Database::transaction(function () use ($id, $producerId, $userId): void {
            $this->editable($id, $producerId);
            Product::setStatus($id, 'supprime');
            Product::recordHistory($id, $userId, 'suppression');
        });
    }

    private function editable(int $id, int $producerId): array
    {
        $product = Product::findForProducer($id, $producerId, true) ?? throw new HttpException(404);
        if ($product['statut'] === 'suspendu') {
            throw new ProductException("Ce produit est suspendu par l'administrateur.");
        }
        return $product;
    }
}
