<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\{Auth, Flash, HttpException, Phone, Response, Session, Validator};
use App\Models\{Checkout, DeliverySlot, DeliveryZone, Order, Payment, Product, Setting};
use App\Services\{CartService, CheckoutService, OrderException, OrderFlow};

/** Du panier au paiement. */
final class CheckoutController extends BuyerController
{
    private const FORM = '/acheteur/commander';
    private const FIELDS = ['zone_id', 'adresse', 'date_livraison', 'creneau_id', 'operateur', 'telephone'];

    public function form(): Response
    {
        $lines = Product::inCartOf($this->userId());
        $totals = CartService::totals($lines);
        if (!$lines || $totals['blocked']) {
            return $this->redirect('/acheteur/panier');
        }
        return $this->view('buyer/checkout', [
            'title' => 'Commander', 'lines' => $lines, 'totals' => $totals,
            'zones' => DeliveryZone::active(), 'zoneId' => (int) old('zone_id', (string) Session::get('zone_id', '')),
            'slots' => DeliverySlot::active(), 'days' => $this->days($lines),
            'address' => Checkout::lastAddress($this->userId()), 'phone' => Phone::format((string) Auth::user()['telephone']),
            'minutes' => Setting::int('reservation_minutes', 15),
        ]);
    }

    public function place(): Response
    {
        $zones = array_column(DeliveryZone::active(), null, 'id');
        $v = Validator::make($this->request->post(), [
            'zone_id'        => 'required|in:' . implode(',', array_keys($zones)),
            'adresse'        => 'required|min:5|max:255',
            'date_livraison' => 'required|in:' . implode(',', $this->days(Product::inCartOf($this->userId()))),
            'creneau_id'     => 'required|in:' . implode(',', array_column(DeliverySlot::active(), 'id')),
            'operateur'      => 'required|in:' . implode(',', array_keys(Payment::OPERATORS)),
            'telephone'      => 'required|phone',
            'sous_total_attendu' => 'required|int',
        ], [
            'zone_id' => 'La zone', 'adresse' => "L'adresse", 'date_livraison' => 'Le jour de livraison', 'creneau_id' => "L'heure de livraison",
            'operateur' => 'Le moyen de paiement', 'telephone' => 'Le numéro qui paie', 'sous_total_attendu' => 'Le total',
        ]);
        if ($v->fails()) {
            $this->keep();
            Flash::withErrors($v->errors());
            Flash::add('danger', current($v->errors()));
            return $this->redirect(self::FORM);
        }
        $d = $v->validated();
        try {
            return $this->redirect((new CheckoutService())->place($this->userId(), [
                'zone' => $zones[$d['zone_id']], 'creneau_id' => (int) $d['creneau_id'], 'date_livraison' => $d['date_livraison'],
                'adresse' => $d['adresse'], 'operateur' => $d['operateur'], 'telephone' => $d['telephone'], 'sous_total_attendu' => (int) $d['sous_total_attendu'],
            ]));
        } catch (OrderException $e) {
            $this->keep();
            Flash::add('danger', $e->getMessage());
            return $this->redirect($e->field === 'total' ? self::FORM : '/acheteur/panier');
        }
    }

    /** Page de paiement (simulation), puis résultat. */
    public function payment(int $id): Response
    {
        $checkout = $this->find($id);
        return $this->view('buyer/payment', ['title' => 'Paiement', 'checkout' => $checkout, 'orders' => Order::ofCheckout($id)]);
    }

    /** Résultat choisi par l'acheteur : seulement avec le fournisseur simulé, jamais en production. */
    public function simulate(int $id): Response
    {
        if ($this->find($id)['fournisseur'] !== 'fake' || config('app.env') === 'production') {
            throw new HttpException(404);
        }
        $service = new CheckoutService();
        if ($this->request->postString('resultat') === 'reussi') {
            $service->confirm($id);
        } else {
            $service->close($id, 'echoue');
        }
        return $this->redirect('/acheteur/paiement/' . $id);
    }

    public function cancel(int $id): Response
    {
        $this->find($id);
        if ((new CheckoutService())->close($id, 'annule')) {
            Flash::add('info', 'Paiement annulé. Votre panier est gardé.');
        }
        return $this->redirect('/acheteur/panier');
    }

    private function find(int $id): array
    {
        return Checkout::findForBuyer($id, $this->userId()) ?? throw new HttpException(404);
    }

    /** @return list<string> */
    private function days(array $lines): array
    {
        return OrderFlow::deliveryDays(array_column($lines, 'date_disponibilite'), Setting::int('livraison_jours_max', 3), date('Y-m-d'));
    }

    private function keep(): void
    {
        $input = [];
        foreach (self::FIELDS as $f) {
            $input[$f] = $this->request->postString($f);
        }
        Flash::withInput($input);
    }
}
