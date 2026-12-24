<?php
declare(strict_types=1);

/**
 * Menu de chaque espace : [adresse, libellé, icône (public/assets/icons.svg), options].
 * Options : mobile = libellé dans la barre du bas sur téléphone (sinon l'entrée est dans le menu du compte) ;
 *           soon = module prévu, sans page pour l'instant.
 */
return [
    'producteur' => [
        ['/producteur', 'Tableau de bord', 'house-door', ['mobile' => 'Accueil']],
        ['/producteur/produits', 'Mes produits', 'box-seam', ['mobile' => 'Produits']],
        ['/producteur/publier', 'Publier', 'plus-lg', ['mobile' => 'Publier']],
        ['/producteur/commandes', 'Commandes', 'receipt', ['mobile' => 'Commandes']],
        ['/producteur/messages', 'Messages', 'chat-left-text', ['mobile' => 'Messages']],
        ['/producteur/portefeuille', 'Mes revenus', 'wallet2', []],
    ],
    'acheteur' => [
        ['/acheteur', 'Tableau de bord', 'house-door', ['mobile' => 'Accueil']],
        ['/acheteur/marche', 'Marché', 'shop', ['mobile' => 'Marché']],
        ['/acheteur/commandes', 'Mes commandes', 'receipt', ['mobile' => 'Commandes']],
        ['/acheteur/favoris', 'Favoris', 'heart', ['mobile' => 'Favoris']],
        ['/acheteur/messages', 'Messages', 'chat-left-text', ['mobile' => 'Messages']],
        ['/acheteur/notifications', 'Notifications', 'bell', []],
        ['/acheteur/portefeuille', 'Mon portefeuille', 'wallet2', []],
        ['/acheteur/profil', 'Mon profil', 'person', []],
        ['/acheteur/parametres', 'Paramètres', 'gear', []],
    ],
    'admin' => [
        ['/admin', 'Tableau de bord', 'house-door', ['mobile' => 'Accueil']],
        ['/admin/producteurs', 'Producteurs', 'people', ['mobile' => 'Producteurs']],
        ['/admin/categories', 'Catégories', 'tags', ['mobile' => 'Catégories']],
        ['/admin/zones', 'Livraison', 'geo-alt', ['mobile' => 'Livraison']],
        ['/admin/creneaux', 'Créneaux', 'clock', ['mobile' => 'Créneaux']],
        ['/admin/commandes', 'Commandes', 'receipt', []],
        ['/admin/litiges', 'Litiges', 'exclamation-triangle', []],
        ['/admin/ventes', 'Ventes', 'basket', []],
        ['/admin/reversements', 'Reversements', 'cash-stack', []],
        ['/admin/reglages', 'Réglages', 'gear', []],
    ],
];
