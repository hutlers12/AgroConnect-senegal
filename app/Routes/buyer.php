<?php
declare(strict_types=1);

use App\Controllers\Buyer\{AccountController, CartController, CheckoutController, HomeController, MarketController, MessagesController, OrdersController, WalletController};
use App\Core\Router;

/** Espace acheteur. */
return function (Router $r): void {
    $buyer = ['role:acheteur'];

    $r->get('/acheteur', [HomeController::class, 'index'], $buyer);

    $r->get('/acheteur/marche', [MarketController::class, 'index'], $buyer);
    $r->get('/acheteur/produits/{id:int}', [MarketController::class, 'show'], $buyer);
    $r->get('/acheteur/producteurs', [MarketController::class, 'producers'], $buyer);
    $r->post('/acheteur/region', [MarketController::class, 'chooseRegion'], $buyer);
    $r->get('/acheteur/favoris', [MarketController::class, 'favorites'], $buyer);
    $r->post('/acheteur/favoris/{id:int}', [MarketController::class, 'toggleFavorite'], $buyer);

    $r->get('/acheteur/panier', [CartController::class, 'index'], $buyer);
    $r->post('/acheteur/panier/{id:int}', [CartController::class, 'add'], $buyer);
    $r->post('/acheteur/panier/{id:int}/quantite', [CartController::class, 'change'], $buyer);
    $r->post('/acheteur/zone', [CartController::class, 'zone'], $buyer);

    $r->get('/acheteur/commandes', [OrdersController::class, 'index'], $buyer);
    $r->get('/acheteur/commandes/{id:int}', [OrdersController::class, 'show'], $buyer);

    $r->post('/acheteur/commandes/{id:int}/recue', [OrdersController::class, 'receive'], $buyer);
    $r->post('/acheteur/commandes/{id:int}/avis', [OrdersController::class, 'review'], $buyer);
    $r->post('/acheteur/commandes/{id:int}/probleme', [OrdersController::class, 'dispute'], $buyer);

    $r->get('/acheteur/commander', [CheckoutController::class, 'form'], $buyer);
    $r->post('/acheteur/commander', [CheckoutController::class, 'place'], $buyer);
    $r->get('/acheteur/paiement/{id:int}', [CheckoutController::class, 'payment'], $buyer);
    $r->post('/acheteur/paiement/{id:int}/simuler', [CheckoutController::class, 'simulate'], $buyer);
    $r->post('/acheteur/paiement/{id:int}/annuler', [CheckoutController::class, 'cancel'], $buyer);

    $r->get('/acheteur/portefeuille', [WalletController::class, 'index'], $buyer);
    $r->get('/acheteur/messages', [MessagesController::class, 'index'], $buyer);
    $r->get('/acheteur/messages/{id:int}', [MessagesController::class, 'show'], $buyer);
    $r->post('/acheteur/messages/{id:int}', [MessagesController::class, 'send'], $buyer);

    $r->get('/acheteur/notifications', [AccountController::class, 'notifications'], $buyer);
    $r->get('/acheteur/profil', [AccountController::class, 'profile'], $buyer);
    $r->post('/acheteur/profil', [AccountController::class, 'saveProfile'], $buyer);
    $r->get('/acheteur/parametres', [AccountController::class, 'settings'], $buyer);
    $r->post('/acheteur/parametres', [AccountController::class, 'savePassword'], $buyer);
    $r->get('/acheteur/aide', [AccountController::class, 'help'], $buyer);
};
