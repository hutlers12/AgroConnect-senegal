<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\{Flash, Response, Session};
use App\Models\{DeliveryZone, Product};
use App\Services\CartService;

final class CartController extends BuyerController
{
    private const MAX = 1_000_000;

    public function index(): Response
    {
        $lines = Product::inCartOf($this->userId());
        $zone = null;
        foreach (DeliveryZone::active() as $z) {
            if ((int) $z['id'] === (int) Session::get('zone_id')) {
                $zone = $z;
            }
        }
        return $this->view('buyer/cart', [
            'title' => 'Mon panier', 'lines' => $lines, 'totals' => CartService::totals($lines),
            'zones' => DeliveryZone::active(), 'zone' => $zone,
        ]);
    }

    public function add(int $id): Response
    {
        $r = (new CartService())->add($this->userId(), $id, $this->quantity());
        $label = '« ' . $r['product']['nom'] . ' » : ' . format_quantity($r['quantity'], $r['product']['unite']) . ' dans votre panier.';
        Flash::add($r['limited'] ? 'warning' : 'success', $label . ($r['limited'] ? " C'est tout le stock disponible." : ''));
        return $this->back('/acheteur/panier');
    }

    public function change(int $id): Response
    {
        if ((new CartService())->change($this->userId(), $id, $this->quantity())) {
            Flash::add('warning', 'Quantité ramenée au stock disponible.');
        }
        return $this->redirect('/acheteur/panier');
    }

    /** Zone de livraison choisie, gardée pendant la session. */
    public function zone(): Response
    {
        $id = (int) $this->request->postString('zone_id');
        if (in_array($id, array_map('intval', array_column(DeliveryZone::active(), 'id')), true)) {
            Session::set('zone_id', $id);
        } else {
            Session::forget('zone_id');
        }
        return $this->back('/acheteur/panier');
    }

    private function quantity(): int
    {
        return max(0, min(self::MAX, (int) $this->request->postString('quantite')));
    }
}
