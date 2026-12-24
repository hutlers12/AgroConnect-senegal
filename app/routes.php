<?php
declare(strict_types=1);

use App\Controllers\{AuthController, HealthController, HomeController, RegisterController};
use App\Core\Router;

return function (Router $r): void {
    // Public
    $r->get('/', [HomeController::class, 'index']);
    $r->get('/credits', [HomeController::class, 'credits']);
    $r->get('/sante', [HealthController::class, 'check']);

    // Authentification
    $r->get('/connexion', [AuthController::class, 'showLogin'], ['guest']);
    $r->post('/connexion', [AuthController::class, 'login'], ['guest']);
    $r->post('/deconnexion', [AuthController::class, 'logout'], ['auth']);

    // Inscription
    $r->get('/inscription', [RegisterController::class, 'choice'], ['guest']);
    $r->get('/inscription/acheteur', [RegisterController::class, 'showBuyer'], ['guest']);
    $r->post('/inscription/acheteur', [RegisterController::class, 'storeBuyer'], ['guest']);
    $r->get('/inscription/producteur', [RegisterController::class, 'showProducer'], ['guest']);
    $r->post('/inscription/producteur', [RegisterController::class, 'storeProducer'], ['guest']);

    // Trois espaces séparés : un fichier de routes et un contrôle de rôle chacun
    (require __DIR__ . '/Routes/producer.php')($r);
    (require __DIR__ . '/Routes/buyer.php')($r);
    (require __DIR__ . '/Routes/admin.php')($r);
};
