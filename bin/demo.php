<?php
declare(strict_types=1);

/**
 * Ajoute des données de démonstration aux comptes de seed.sql : photos, promotions, commandes, avis.
 *   php bin/demo.php
 * Refusé en production. Ne fait rien si l'acheteur de démonstration a déjà des commandes.
 */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
define('ROOT_PATH', dirname(__DIR__));
require ROOT_PATH . '/vendor/autoload.php';

use App\Core\{Config, Database};
use App\Models\User;

Dotenv\Dotenv::createImmutable(ROOT_PATH)->safeLoad();
Config::load(ROOT_PATH . '/app/Config');

function stop(string $message): never
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

if (Config::get('app.env') !== 'local') {
    stop('Refusé : APP_ENV doit valoir « local ».');
}
$buyer = User::findByPhone('772000001') ?? stop('Compte de démonstration 77 200 00 01 absent : chargez d\'abord database/seed.sql.');
$uid = (int) $buyer['id'];
if (Database::fetchOne('SELECT 1 AS x FROM commandes WHERE acheteur_id = :u LIMIT 1', ['u' => $uid]) !== null) {
    stop('Cet acheteur a déjà des commandes : rien à faire.');
}

Database::transaction(function () use ($uid): void {
    $products = [];
    foreach ([
        ['771000001', 'Tomates fraîches', 'tomates', 750, 1], ['771000001', 'Piment local', 'piment', null, 0], ['771000001', 'Carottes', 'carottes', null, 0],
        ['771000002', 'Oignons de Potou', 'oignons', null, 0], ['771000002', 'Pommes de terre', 'pommes-de-terre', null, 0], ['771000002', 'Choux', 'choux', 350, 0],
        ['771000003', 'Mangues Kent', 'mangues', null, 1], ['771000003', 'Patates douces', 'patates-douces', null, 0],
    ] as [$phone, $name, $photo, $old, $bio]) {
        $p = Database::fetchOne(
            'SELECT p.id, p.producteur_id, p.nom, p.unite, p.prix_unitaire, p.photo FROM produits p JOIN producteurs r ON r.id = p.producteur_id
             JOIN utilisateurs u ON u.id = r.utilisateur_id WHERE u.telephone = :t AND p.nom = :n ORDER BY p.id LIMIT 1',
            ['t' => $phone, 'n' => $name]
        );
        if ($p === null) {
            continue;
        }
        if ($p['photo'] === null) {
            Database::execute('UPDATE produits SET photo = :f, bio = :b, prix_barre = :o WHERE id = :id AND (:o2 IS NULL OR prix_unitaire < :o3)',
                ['f' => "demo/$photo.jpg", 'b' => $bio, 'o' => $old, 'o2' => $old, 'o3' => $old, 'id' => $p['id']]);
        }
        $products[$photo] = $p + ['old' => $old !== null && $old > (int) $p['prix_unitaire'] ? $old : null];
    }

    $zone = Database::fetchOne('SELECT id, tarif FROM zones_livraison ORDER BY id LIMIT 1') ?? stop('Aucune zone de livraison.');
    $slot = Database::fetchOne('SELECT id FROM creneaux_livraison ORDER BY id LIMIT 1') ?? stop('Aucun créneau de livraison.');

    // [jours passés, statut, [produit => quantité], note]
    foreach ([
        [26, 'livree', ['oignons' => 25], 4], [21, 'livree', ['tomates' => 20], 5], [17, 'livree', ['mangues' => 2], 5],
        [12, 'livree', ['pommes-de-terre' => 30, 'choux' => 10], 4], [6, 'livree', ['tomates' => 15], 5], [5, 'livree', ['patates-douces' => 20], 4],
        [3, 'livree', ['choux' => 25], 5], [2, 'remise_livreur', ['oignons' => 20], null], [1, 'confirmee', ['tomates' => 10, 'piment' => 2], null],
    ] as [$ago, $status, $items, $note]) {
        $items = array_intersect_key($items, $products);
        if ($items === []) {
            continue;
        }
        $sub = 0;
        foreach ($items as $key => $qty) {
            $sub += $qty * (int) $products[$key]['prix_unitaire'];
        }
        $producer = (int) $products[array_key_first($items)]['producteur_id'];
        $fee = (int) $zone['tarif'];
        $at = date('Y-m-d H:i:s', strtotime("-$ago days"));
        Database::execute(
            "INSERT INTO checkouts (acheteur_id, zone_id, creneau_id, date_livraison, adresse, sous_total, frais_livraison, total, statut, expire_le, cree_le)
             VALUES (:u, :z, :c, :d, 'Adresse de démonstration', :s, :f, :t, 'paye', :e, :a)",
            ['u' => $uid, 'z' => $zone['id'], 'c' => $slot['id'], 'd' => date('Y-m-d', strtotime($at . ' +1 day')), 's' => $sub, 'f' => $fee, 't' => $sub + $fee, 'e' => $at, 'a' => $at]
        );
        $checkout = Database::lastId();
        Database::execute(
            "INSERT INTO paiements (checkout_id, fournisseur, operateur, telephone_paiement, reference_interne, montant, statut, cree_le) VALUES (:k, 'fake', 'wave', '772000001', :r, :m, 'reussi', :a)",
            ['k' => $checkout, 'r' => 'DEMO-' . $checkout, 'm' => $sub + $fee, 'a' => $at]
        );
        $commission = (int) round($sub * .08);
        Database::execute(
            'INSERT INTO commandes (checkout_id, acheteur_id, producteur_id, sous_total, frais_livraison, total, taux_commission, commission, net_producteur, statut, cree_le)
             VALUES (:k, :u, :p, :s, :f, :t, 8, :c, :n, :st, :a)',
            ['k' => $checkout, 'u' => $uid, 'p' => $producer, 's' => $sub, 'f' => $fee, 't' => $sub + $fee, 'c' => $commission, 'n' => $sub - $commission, 'st' => $status, 'a' => $at]
        );
        $order = Database::lastId();
        foreach ($items as $key => $qty) {
            $p = $products[$key];
            Database::execute(
                'INSERT INTO lignes_commande (commande_id, produit_id, nom_produit, unite, quantite, prix_unitaire, prix_barre, total_ligne) VALUES (:o, :p, :n, :u, :q, :pu, :pb, :t)',
                ['o' => $order, 'p' => $p['id'], 'n' => $p['nom'], 'u' => $p['unite'], 'q' => $qty, 'pu' => $p['prix_unitaire'], 'pb' => $p['old'], 't' => $qty * (int) $p['prix_unitaire']]
            );
        }
        if ($status === 'livree') {
            Database::execute('INSERT INTO avis (commande_id, acheteur_id, producteur_id, note, cree_le) VALUES (:o, :u, :p, :n, :a)',
                ['o' => $order, 'u' => $uid, 'p' => $producer, 'n' => $note, 'a' => $at]);
            Database::execute('INSERT INTO reversements (producteur_id, commande_id, montant, cree_le) VALUES (:p, :o, :m, :a)',
                ['p' => $producer, 'o' => $order, 'm' => $sub - $commission, 'a' => $at]);
        }
    }

    foreach (['carottes', 'mangues', 'choux'] as $key) {
        if (isset($products[$key])) {
            Database::execute('INSERT IGNORE INTO consultations (utilisateur_id, produit_id) VALUES (:u, :p)', ['u' => $uid, 'p' => $products[$key]['id']]);
        }
    }
    foreach (['tomates', 'mangues'] as $key) {
        if (isset($products[$key])) {
            Database::execute('INSERT IGNORE INTO favoris (utilisateur_id, produit_id) VALUES (:u, :p)', ['u' => $uid, 'p' => $products[$key]['id']]);
        }
    }
    Database::execute("INSERT INTO notifications (utilisateur_id, canal, sujet, message, statut) VALUES (:u, 'log', 'Commande en livraison', 'Votre commande d''oignons est chez le livreur.', 'envoye')", ['u' => $uid]);
});
echo "Données de démonstration ajoutées. Connectez-vous avec 77 200 00 01.\n";
