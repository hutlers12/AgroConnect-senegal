<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Auth, Flash, HttpException, Response, Validator};
use App\Models\{Dispute, Order, Payment, Payout, Review};
use App\Services\{OrderException, OrderFlow, OrderService};

final class OrdersController extends SpaceController
{
    public function index(): Response
    {
        $counts = Order::groupCounts(null);
        $group = $this->request->queryString('etat');
        $group = isset($counts[$group]) ? $group : 'toutes';
        $q = mb_substr(trim($this->request->queryString('q')), 0, 80);
        return $this->view('admin/orders', ['title' => 'Commandes', 'orders' => Order::listed(null, $group, 200, $q), 'counts' => $counts, 'group' => $group, 'q' => $q]);
    }

    public function show(int $id): Response
    {
        $order = Order::find($id) ?? throw new HttpException(404);
        $paid = $order['checkout_statut'] === 'paye';
        return $this->view('admin/order', [
            'title' => 'Commande ' . Order::reference($id), 'order' => $order, 'lines' => Order::lines($id), 'dates' => Order::dates($id),
            'review' => Review::find($id), 'dispute' => Dispute::ofOrder($id), 'refund' => Payment::refundOf($id), 'paidOut' => Payout::isPaid($id),
            'payment' => Payment::successful((int) $order['checkout_id']),
            'canRefund' => $paid && in_array($order['statut'], [...OrderFlow::STEPS, 'litige'], true) && !Payout::isPaid($id),
        ]);
    }

    public function delivered(int $id): Response
    {
        return $this->act($id, function (OrderService $s, int $admin) use ($id): string {
            $s->advance($id, 'recevoir', 'admin', 0, $admin);
            return 'Livraison enregistrée. Le producteur a une somme à recevoir.';
        });
    }

    public function refund(int $id): Response
    {
        return $this->withReason($id, static fn (OrderService $s, int $admin, string $reason): string
            => 'Commande annulée. À rembourser : ' . format_fcfa($s->refund($id, $admin, $reason)) . '.');
    }

    public function resume(int $id): Response
    {
        return $this->withReason($id, static function (OrderService $s, int $admin, string $reason) use ($id): string {
            $s->resume($id, $admin, $reason);
            return 'Litige clos sans remboursement. La commande reprend.';
        });
    }

    private function withReason(int $id, callable $action): Response
    {
        $v = Validator::make($this->request->post(), ['motif' => 'required|min:5|max:255'], ['motif' => 'La décision']);
        if ($v->fails()) {
            Flash::add('danger', $v->errors()['motif']);
            return $this->redirect('/admin/commandes/' . $id);
        }
        return $this->act($id, static fn (OrderService $s, int $admin): string => $action($s, $admin, $v->validated()['motif']));
    }

    private function act(int $id, callable $action): Response
    {
        try {
            Flash::add('success', $action(new OrderService(), (int) Auth::id()));
        } catch (OrderException $e) {
            Flash::add('danger', $e->getMessage());
        }
        return $this->redirect('/admin/commandes/' . $id);
    }
}
