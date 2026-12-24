<?php
declare(strict_types=1);

namespace App\Controllers\Buyer;

use App\Core\Response;
use App\Models\{Order, Payment};

final class WalletController extends BuyerController
{
    public function index(): Response
    {
        return $this->view('buyer/wallet', [
            'title' => 'Mon portefeuille', 'totals' => Payment::totals($this->userId()),
            'savings' => Order::savings($this->userId()), 'movements' => Payment::movements($this->userId()),
        ]);
    }
}
