<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Services\CheckoutService;

/** Base des trois espaces connectés : même gabarit, menu propre à chaque rôle (app/Config/navigation.php). */
abstract class SpaceController extends Controller
{
    protected string $layout = 'layouts/space';

    public function __construct(Request $request)
    {
        parent::__construct($request);
        (new CheckoutService())->releaseExpired();
    }
}
