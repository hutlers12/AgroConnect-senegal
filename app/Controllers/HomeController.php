<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Response;
use App\Models\Product;

final class HomeController extends Controller
{
    public function index(): Response
    {
        return $this->view('home/index', ['title' => 'Du champ à votre table', 'products' => Product::search([], 'vedette', 4)]);
    }

    public function credits(): Response
    {
        return $this->view('home/credits', ['title' => 'Crédits']);
    }
}
