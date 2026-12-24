<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Flash, HttpException, Response, Validator};
use App\Models\{Payout, Producer};
use App\Services\{OrderException, OrderService};

/** Argent à envoyer aux producteurs. L'envoi se fait hors de l'application ; on enregistre ici sa référence. */
final class PayoutsController extends SpaceController
{
    public function index(): Response
    {
        return $this->view('admin/payouts', ['title' => 'Reversements', 'due' => Payout::dueByProducer(), 'transfers' => Payout::transfers()]);
    }

    public function pay(int $id): Response
    {
        $producer = Producer::find($id) ?? throw new HttpException(404);
        $v = Validator::make($this->request->post(), ['reference' => 'required|min:3|max:80', 'montant' => 'required|int'], ['reference' => 'La référence du transfert', 'montant' => 'Le montant']);
        if ($v->fails()) {
            Flash::add('danger', current($v->errors()));
            return $this->redirect('/admin/reversements');
        }
        $d = $v->validated();
        try {
            (new OrderService())->payOut($id, $d['montant'], $d['reference']);
            Flash::add('success', format_fcfa($d['montant']) . ' enregistrés comme envoyés à ' . $producer['nom'] . '.');
        } catch (OrderException $e) {
            Flash::add('danger', $e->getMessage());
        }
        return $this->redirect('/admin/reversements');
    }
}
