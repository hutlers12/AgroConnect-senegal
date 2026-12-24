<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\Response;
use App\Models\Order;

final class SalesController extends SpaceController
{
    public function index(): Response
    {
        $days = $this->request->queryString('periode') === '30' ? 30 : 7;
        return $this->view('admin/sales', [
            'title' => 'Ventes', 'days' => $days, 'summary' => Order::platformPeriod($days), 'series' => Order::platformDaily($days),
            'rankings' => [
                'Produits les plus vendus' => Order::best('produits', $days),
                'Meilleurs producteurs'    => Order::best('producteurs', $days),
                'Ventes par région'        => Order::best('regions', $days, 14),
            ],
        ]);
    }
}
