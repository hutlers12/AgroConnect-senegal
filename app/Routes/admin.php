<?php
declare(strict_types=1);

use App\Controllers\Admin\{CategoriesController, DisputesController, HomeController, OrdersController, PayoutsController, ProducersController, SalesController, SettingsController, SlotsController, ZonesController};
use App\Core\Router;

/** Administration : tout est réservé au rôle admin, relu en base à chaque requête. */
return function (Router $r): void {
    $admin = ['role:admin'];
    $r->get('/admin', [HomeController::class, 'index'], $admin);

    $r->get('/admin/producteurs', [ProducersController::class, 'index'], $admin);
    $r->post('/admin/producteurs/{id:int}/valider', [ProducersController::class, 'valider'], $admin);
    $r->post('/admin/producteurs/{id:int}/refuser', [ProducersController::class, 'refuser'], $admin);
    $r->post('/admin/producteurs/{id:int}/suspendre', [ProducersController::class, 'suspendre'], $admin);

    $r->get('/admin/categories', [CategoriesController::class, 'index'], $admin);
    $r->post('/admin/categories', [CategoriesController::class, 'store'], $admin);
    $r->post('/admin/categories/{id:int}', [CategoriesController::class, 'update'], $admin);
    $r->post('/admin/categories/{id:int}/etat', [CategoriesController::class, 'toggle'], $admin);

    $r->get('/admin/zones', [ZonesController::class, 'index'], $admin);
    $r->post('/admin/zones', [ZonesController::class, 'store'], $admin);
    $r->post('/admin/zones/{id:int}', [ZonesController::class, 'update'], $admin);
    $r->post('/admin/zones/{id:int}/etat', [ZonesController::class, 'toggle'], $admin);

    $r->get('/admin/creneaux', [SlotsController::class, 'index'], $admin);
    $r->post('/admin/creneaux', [SlotsController::class, 'store'], $admin);
    $r->post('/admin/creneaux/{id:int}/etat', [SlotsController::class, 'toggle'], $admin);

    $r->get('/admin/commandes', [OrdersController::class, 'index'], $admin);
    $r->get('/admin/commandes/{id:int}', [OrdersController::class, 'show'], $admin);
    $r->post('/admin/commandes/{id:int}/livree', [OrdersController::class, 'delivered'], $admin);
    $r->post('/admin/commandes/{id:int}/rembourser', [OrdersController::class, 'refund'], $admin);
    $r->post('/admin/commandes/{id:int}/reprendre', [OrdersController::class, 'resume'], $admin);
    $r->get('/admin/litiges', [DisputesController::class, 'index'], $admin);

    $r->get('/admin/ventes', [SalesController::class, 'index'], $admin);
    $r->get('/admin/reversements', [PayoutsController::class, 'index'], $admin);
    $r->post('/admin/reversements/{id:int}', [PayoutsController::class, 'pay'], $admin);
    $r->get('/admin/reglages', [SettingsController::class, 'index'], $admin);
    $r->post('/admin/reglages', [SettingsController::class, 'save'], $admin);
};
