<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\Response;
use App\Models\{Favorite, Order, Producer, Product};

final class HomeController extends BuyerController
{
    public function index(): Response
    {
        $userId = $this->userId();
        $days = $this->request->queryString('periode') === '30' ? 30 : 7;
        $products = Product::search(['region' => $this->region()], 'vedette', 4);
        $viewed = Product::recentlyViewed($userId, 4);
        $shown = array_map('intval', array_column([...$products, ...$viewed], 'id'));

        return $this->view('buyer/home', [
            'title'       => 'Tableau de bord',
            'region'      => $this->region(),
            'available'   => Product::countVisible(),
            'summary'     => Order::buyerSummary($userId),
            'savings'     => Order::savings($userId),
            'regions'     => Producer::countByRegion(),
            'products'    => $products,
            'favorites'   => Favorite::ids($userId),
            'orders'      => Order::forBuyer($userId, 4),
            'days'        => $days,
            'series'      => Order::dailySpend($userId, $days),
            'viewed'      => $viewed,
            'recommended' => Product::recommended($userId, $shown, 4),
        ]);
    }
}
