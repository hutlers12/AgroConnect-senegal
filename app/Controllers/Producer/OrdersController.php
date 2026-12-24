<?php
declare(strict_types=1);

namespace App\Controllers\Producer;

use App\Core\{Auth, Flash, HttpException, Response, Validator};
use App\Models\{Dispute, Order, Payout, Review};
use App\Services\{OrderException, OrderFlow, OrderService};

/** Commandes payées reçues par le producteur. */
final class OrdersController extends ProducerController
{
    public function index(): Response
    {
        $id = (int) $this->producer()['id'];
        $counts = Order::groupCounts($id);
        $group = $this->request->queryString('etat');
        $group = isset($counts[$group]) ? $group : 'a_preparer';
        return $this->view('producer/orders', ['title' => 'Commandes', 'orders' => Order::listed($id, $group), 'counts' => $counts, 'group' => $group]);
    }

    public function show(int $id): Response
    {
        $producer = $this->producer();
        $order = Order::findForProducer($id, (int) $producer['id']) ?? throw new HttpException(404);
        $canEdit = $producer['statut_validation'] === 'valide';
        return $this->view('producer/order', [
            'title' => 'Commande ' . Order::reference($id), 'order' => $order, 'lines' => Order::lines($id), 'dates' => Order::dates($id),
            'review' => Review::find($id), 'dispute' => Dispute::ofOrder($id),
            'action' => $canEdit ? OrderFlow::actionFor($order['statut'], 'producteur') : null,
            'canDispute' => $canEdit && OrderFlow::canDispute($order['statut'], Order::deliveredAt($id), Payout::isPaid($id)),
        ]);
    }

    public function advance(int $id): Response
    {
        return $this->act($id, fn (OrderService $s, int $p, int $u) => $s->advance($id, $this->request->postString('action'), 'producteur', $p, $u),
            "La commande avance. L'acheteur est prévenu.");
    }

    public function dispute(int $id): Response
    {
        $v = Validator::make($this->request->post(), ['motif' => 'required|min:10|max:500'], ['motif' => 'La description du problème']);
        if ($v->fails()) {
            Flash::add('danger', $v->errors()['motif']);
            return $this->redirect('/producteur/commandes/' . $id);
        }
        return $this->act($id, fn (OrderService $s, int $p, int $u) => $s->dispute($id, 'producteur', $p, $u, $v->validated()['motif']),
            "Problème signalé. AgroConnect l'examine et vous répondra.");
    }

    private function act(int $id, callable $action, string $success): Response
    {
        try {
            $action(new OrderService(), (int) $this->producer()['id'], (int) Auth::id());
            Flash::add('success', $success);
        } catch (OrderException $e) {
            Flash::add('danger', $e->getMessage());
        }
        return $this->redirect('/producteur/commandes/' . $id);
    }
}
