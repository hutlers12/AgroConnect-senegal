<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\{Flash, HttpException, Response, Validator};
use App\Models\{Dispute, Order, Payment, Payout, Review};
use App\Services\{OrderException, OrderFlow, OrderService};

final class OrdersController extends BuyerController
{
    public function index(): Response
    {
        return $this->view('buyer/orders', ['title' => 'Mes commandes', 'orders' => Order::forBuyer($this->userId())]);
    }

    public function show(int $id): Response
    {
        $order = Order::findForBuyer($id, $this->userId()) ?? throw new HttpException(404);
        return $this->view('buyer/order', [
            'title' => 'Commande ' . Order::reference($id), 'order' => $order, 'lines' => Order::lines($id),
            'dates' => Order::dates($id), 'review' => Review::find($id), 'dispute' => Dispute::ofOrder($id), 'refund' => Payment::refundOf($id),
            'canDispute' => OrderFlow::canDispute($order['statut'], Order::deliveredAt($id), Payout::isPaid($id)),
        ]);
    }

    public function receive(int $id): Response
    {
        return $this->act($id, fn (OrderService $s) => $s->advance($id, 'recevoir', 'acheteur', $this->userId(), $this->userId()),
            'Merci. Votre commande est livrée, vous pouvez donner votre avis.');
    }

    public function review(int $id): Response
    {
        $v = Validator::make($this->request->post(), ['note' => 'required|int|between:1,5', 'commentaire' => 'max:500'], ['note' => 'La note', 'commentaire' => 'Le commentaire']);
        if ($v->fails()) {
            return $this->fail($id, $v->errors());
        }
        $d = $v->validated();
        return $this->act($id, fn (OrderService $s) => $s->review($id, $this->userId(), $d['note'], $d['commentaire']), 'Merci pour votre avis.');
    }

    public function dispute(int $id): Response
    {
        $v = Validator::make($this->request->post(), ['motif' => 'required|min:10|max:500'], ['motif' => 'La description du problème']);
        if ($v->fails()) {
            return $this->fail($id, $v->errors());
        }
        return $this->act($id, fn (OrderService $s) => $s->dispute($id, 'acheteur', $this->userId(), $this->userId(), $v->validated()['motif']),
            "Problème signalé. AgroConnect l'examine et vous répondra dans vos notifications.");
    }

    private function act(int $id, callable $action, string $success): Response
    {
        try {
            $action(new OrderService());
            Flash::add('success', $success);
        } catch (OrderException $e) {
            Flash::add('danger', $e->getMessage());
        }
        return $this->redirect('/acheteur/commandes/' . $id);
    }

    private function fail(int $id, array $errors): Response
    {
        Flash::add('danger', reset($errors));
        return $this->redirect('/acheteur/commandes/' . $id);
    }
}
