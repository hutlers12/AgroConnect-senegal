<?php
declare(strict_types=1);

namespace App\Controllers\Producer;

use App\Controllers\SpaceController;
use App\Core\{Auth, HttpException};
use App\Models\Producer;

abstract class ProducerController extends SpaceController
{
    /** Fiche du producteur connecté : l'identifiant ne vient jamais de la requête. */
    protected function producer(): array
    {
        return Producer::findByUserId((int) Auth::id()) ?? throw new HttpException(403);
    }
}
