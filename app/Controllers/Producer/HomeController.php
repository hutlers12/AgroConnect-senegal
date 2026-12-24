<?php
declare(strict_types=1);

namespace App\Controllers\Producer;

use App\Core\{Auth, Response};
use App\Models\{Notification, Order, Product};

final class HomeController extends ProducerController
{
    public function index(): Response
    {
        $producer = $this->producer();
        $id = (int) $producer['id'];
        $days = $this->request->queryString('periode') === '30' ? 30 : 7;
        return $this->view('producer/home', [
            'title'         => 'Tableau de bord',
            'user'          => Auth::user(),
            'producer'      => $producer,
            'days'          => $days,
            'series'        => Order::dailySales($id, $days),
            'counts'        => Product::countsForProducer($id),
            'summary'       => Order::producerSummary($id),
            'products'      => Product::forProducer($id, 'tous', 4),
            'notifications' => Notification::latestFor((int) Auth::id(), 3),
        ]);
    }
}
