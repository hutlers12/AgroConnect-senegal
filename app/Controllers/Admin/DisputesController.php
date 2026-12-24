<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\SpaceController;
use App\Core\Response;
use App\Models\Dispute;

final class DisputesController extends SpaceController
{
    public function index(): Response
    {
        return $this->view('admin/disputes', ['title' => 'Litiges', 'disputes' => Dispute::all()]);
    }
}
