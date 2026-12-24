<?php
declare(strict_types=1);

use App\Controllers\Producer\{HomeController, MessagesController, OrdersController, ProductsController, WalletController};
use App\Core\Router;

/** Espace producteur. Un compte non validé peut consulter, jamais publier ni modifier. */
return function (Router $r): void {
    $read = ['role:producteur'];
    $write = ['role:producteur', 'producteur_valide'];

    $r->get('/producteur', [HomeController::class, 'index'], $read);
    $r->get('/producteur/produits', [ProductsController::class, 'index'], $read);

    $r->get('/producteur/publier', [ProductsController::class, 'create'], $write);
    $r->post('/producteur/publier', [ProductsController::class, 'store'], $write);
    $r->get('/producteur/produits/{id:int}', [ProductsController::class, 'edit'], $write);
    $r->post('/producteur/produits/{id:int}', [ProductsController::class, 'update'], $write);
    $r->post('/producteur/produits/{id:int}/etat', [ProductsController::class, 'toggle'], $write);
    $r->post('/producteur/produits/{id:int}/supprimer', [ProductsController::class, 'delete'], $write);

    $r->get('/producteur/commandes', [OrdersController::class, 'index'], $read);
    $r->get('/producteur/commandes/{id:int}', [OrdersController::class, 'show'], $read);
    $r->post('/producteur/commandes/{id:int}/etape', [OrdersController::class, 'advance'], $write);
    $r->post('/producteur/commandes/{id:int}/probleme', [OrdersController::class, 'dispute'], $write);

    $r->get('/producteur/portefeuille', [WalletController::class, 'index'], $read);
    $r->get('/producteur/messages', [MessagesController::class, 'index'], $read);
    $r->get('/producteur/messages/{id:int}', [MessagesController::class, 'show'], $read);
    $r->post('/producteur/messages/{id:int}', [MessagesController::class, 'send'], $write);
};
