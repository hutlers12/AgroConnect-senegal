<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\{Database, Response};
use App\Models\{Order, Producer, Product};

final class HomeController extends SpaceController
{
    public function index(): Response
    {
        $users = ['acheteur' => 0, 'producteur' => 0, 'admin' => 0];
        foreach (Database::fetchAll('SELECT role, COUNT(*) AS n FROM utilisateurs GROUP BY role') as $row) {
            $users[$row['role']] = (int) $row['n'];
        }
        return $this->view('admin/home', [
            'title'     => 'Administration',
            'producers' => Producer::countsByStatus(),
            'users'     => $users,
            'summary'   => Order::platformSummary(),
            'visible'   => Product::countVisible(),
        ]);
    }
}
