# AgroConnect Sénégal — MVP

Plateforme de vente directe producteurs (Thiès, Niayes) → acheteurs (Dakar). Projet de fin d'études.

Photos sous licence CC BY 2.0 : garder la page `/credits`, ou remplacer les photos. La photo de la bannière est `public/assets/img/producteur-nguentou-puul.jpg`.

**État : étapes 0 (socle), 1 (base de données), 2 (inscription), 3 (espace admin) 4 (espace producteur), 5 (marché, recherche, fiche produit), 6 (panier et commande), 7 (paiement simulé), 8 (suivi, avis, litiges, messages) et 9 (ventes, reversements, réglages) terminées.** Prochaine étape : brancher Wave et Orange Money.

L'organisation du code et l'emplacement des futurs modules sont décrits dans [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md).

**Inscription** : `/inscription` (choix), `/inscription/acheteur`, `/inscription/producteur`. Le rôle est imposé par le serveur ; un producteur naît « en attente » et ne peut pas publier (`/producteur/publier`) tant que l'admin ne l'a pas validé.

## Prérequis
PHP ≥ 8.1 (extensions `pdo_mysql`, `mbstring`, `gd` pour les photos, `exif` conseillée), Composer, MySQL ≥ 8.0.16 ou MariaDB ≥ 10.6.

## Installation locale
```bash
composer install
cp .env.example .env          # puis renseigner DB_USER / DB_PASS

# Base de données
mysql -u root -p -e "CREATE DATABASE agroconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                     CREATE USER 'agroconnect'@'localhost' IDENTIFIED BY 'CHANGEZ_MOI';
                     GRANT ALL ON agroconnect.* TO 'agroconnect'@'localhost';"
mysql -u agroconnect -p agroconnect < database/schema.sql
mysql -u agroconnect -p agroconnect < database/seed.sql    # démo uniquement
php bin/migrate.php                                        # à relancer après chaque mise à jour du code

php -S localhost:8000 -t public
```
Ouvrir http://localhost:8000. Santé du serveur : http://localhost:8000/sante

Sous XAMPP, activer les photos en retirant le `;` devant `extension=gd` dans `php.ini`, puis redémarrer le serveur.

**Mise à jour d'une installation existante** : garder son `.env` et son dossier `public/uploads/produits`, remplacer le code, puis lancer `php bin/migrate.php`. Les données sont conservées.

**Données de démonstration** (local seulement) : `php bin/demo.php` ajoute photos, commandes et avis au compte acheteur 77 200 00 01, pour voir le tableau de bord rempli.

**Espace acheteur** (`/acheteur`) : tableau de bord, marché, fiche produit, panier, favoris, commandes, notifications, profil, paramètres. Aussi : `/acheteur/commander` (livraison et moyen de paiement), `/acheteur/paiement/{id}` (simulation), suivi de commande, réception, avis, signalement d'un problème, messages et portefeuille.

**Espace producteur** (`/producteur`) : tableau de bord, `/producteur/produits` (modifier, masquer, supprimer) et `/producteur/publier`, `/producteur/commandes` (accepter, prête, remise au livreur), `/producteur/messages`, `/producteur/portefeuille` (revenus). Un produit épuisé, masqué ou d'un producteur suspendu n'est plus visible des acheteurs.

**Espace administrateur** (`/admin`, rôle admin uniquement) :
- `/admin/producteurs` : valider, refuser (motif obligatoire), suspendre (motif obligatoire) et réactiver ; recherche par nom, téléphone, commune, zone ou culture. Chaque décision notifie le producteur (journal `notifications` pour l'instant).
- `/admin/categories`, `/admin/zones`, `/admin/creneaux` : ajout, modification, activation / désactivation (jamais de suppression, pour ne pas casser l'historique).
- `/admin/commandes` : toutes les commandes, livraison, annulation avec remboursement. `/admin/litiges` : problèmes signalés.
- `/admin/ventes` : ventes, commission, classements. `/admin/reversements` : argent à envoyer aux producteurs. `/admin/reglages` : commission, temps pour payer, jours de livraison.

**Commande** : `payée → acceptée → prête → chez le livreur → livrée`. Le stock est réservé pendant le paiement (15 min), puis vendu ou rendu. La part du producteur est due à la livraison. Règles dans `app/Services/OrderFlow.php`.

**Paiement** : `PAYMENT_PROVIDER=fake` simule le paiement, sans argent réel. Il est refusé si `APP_ENV=production`. Les remboursements et les reversements sont enregistrés dans l'application ; l'argent s'envoie à la main.

## Comptes de démonstration
| Rôle | Téléphone | Mot de passe |
|---|---|---|
| Administrateur | 77 000 00 00 | `Admin@2026` |
| Producteur (validé) | 77 100 00 01 (Awa Ndiaye), …02, …03 | `Test@2026` |
| Producteur (en attente) | 77 100 00 04, 77 100 00 05 | `Test@2026` |
| Acheteur | 77 200 00 01 (Chez Fatou), …02, …03 | `Test@2026` |

## Tests
```bash
composer test        # ou : vendor/bin/phpunit (82 tests)
```

## Structure
```
public/          seul dossier exposé (index.php, assets, uploads)
app/Core/        noyau : Router, Request/Response, Database, Auth, Csrf, Session, Validator, Phone, View
app/Controllers/ contrôleurs minces
app/Models/      accès aux données (requêtes préparées PDO)
app/Services/    logique métier (CheckoutService : commande et stock ; OrderService : suivi, litiges, reversements ; PaymentProvider : opérateurs)
app/Views/       gabarits PHP (tout est échappé avec e())
app/Config/      configuration (lit .env)
app/routes.php   pages publiques ; app/Routes/ : un fichier par espace (producer, buyer, admin)
bin/migrate.php  met la base à jour
database/        schema.sql, seed.sql, migrations/
deploy/          nginx.conf, backup.sh
tests/           PHPUnit
```

## Sécurité déjà en place
Requêtes préparées partout · mots de passe `password_hash` · jeton CSRF sur tout POST · session régénérée à la connexion, cookie HttpOnly/SameSite/Secure · limitation des essais de connexion (5 par téléphone+IP / 15 min) · contrôle de rôle sur chaque espace, relu en base à chaque requête (compte suspendu = déconnecté) · en-têtes CSP, X-Frame-Options, nosniff · erreurs journalisées dans `storage/logs`, jamais affichées en production.

## Mise en production (VPS)
1. `APP_ENV=production`, `APP_DEBUG=false` dans `.env` ; `composer install --no-dev --optimize-autoloader`.
2. Nginx : `deploy/nginx.conf` + HTTPS (certbot). PHP-FPM 8.3.
3. **Ne pas charger `seed.sql`** ; créer le vrai compte admin avec un mot de passe fort.
4. Sauvegarde : `deploy/backup.sh` en cron (base seulement ; sauvegarder aussi `public/uploads/`, qui contient les photos).
   Après chaque mise à jour du code : `php bin/migrate.php`.
5. `storage/` et `public/uploads/` accessibles en écriture au seul utilisateur PHP.
