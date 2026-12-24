<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Database, Response};

final class HealthController extends Controller
{
    /** Sonde de supervision : ne révèle aucun détail interne. */
    public function check(): Response
    {
        try {
            Database::pdo()->query('SELECT 1');
            $db = true;
        } catch (\Throwable) {
            $db = false;
        }
        return Response::json(['status' => $db ? 'ok' : 'degraded', 'db' => $db], $db ? 200 : 503);
    }
}
