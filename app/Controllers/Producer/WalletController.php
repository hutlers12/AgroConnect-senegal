<?php
declare(strict_types=1);

namespace App\Controllers\Producer;

use App\Core\Response;
use App\Models\Payout;

final class WalletController extends ProducerController
{
    public function index(): Response
    {
        $id = (int) $this->producer()['id'];
        return $this->view('producer/wallet', ['title' => 'Mes revenus', 'totals' => Payout::totals($id), 'payouts' => Payout::forProducer($id)]);
    }
}
