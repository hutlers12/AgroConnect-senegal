# Architecture

## Trois espaces séparés

| | Producteur | Acheteur | Administrateur |
|---|---|---|---|
| Adresses | `/producteur…` | `/acheteur…` | `/admin…` |
| Routes | `app/Routes/producer.php` | `app/Routes/buyer.php` | `app/Routes/admin.php` |
| Contrôleurs | `app/Controllers/Producer/` | `app/Controllers/Buyer/` | `app/Controllers/Admin/` |
| Vues | `app/Views/producer/` | `app/Views/buyer/` | `app/Views/admin/` |

Le gabarit `layouts/space.php` est commun. Le menu de chaque rôle est dans `app/Config/navigation.php`.
Le rôle est vérifié sur chaque route et relu en base à chaque requête.

## Règles

- Un contrôleur lit la requête et choisit la page ; la logique métier va dans `app/Services/`, le SQL dans `app/Models/`.
- Un service extérieur passe par une interface, une classe par fournisseur, et un choix dans `.env`. Le modèle à suivre est `Notifier`, `FakeNotifier`, `NotifierFactory`.
- Toute évolution de la base est un nouveau fichier numéroté dans `database/migrations/`. Ne jamais modifier un fichier déjà appliqué, ni `schema.sql`.

## Design

Couleurs, arrondis et ombres sont des variables au début de `public/assets/css/app.css`. Police Inter et Bootstrap Icons sont dans le projet (aucun service extérieur). Une icône s'ajoute dans `public/assets/icons.svg` et s'affiche avec `icon('nom')`.

## Où brancher les futurs modules

| Module | Déjà prêt | À créer |
|---|---|---|
| Wave, Orange Money, Free Money | Interface `PaymentProvider`, simulation `FakePaymentProvider`, choix dans `PaymentProviderFactory` ; `CheckoutService::confirm()` et `close()`, sans risque si l'opérateur confirme deux fois ; option de route `nocsrf` | Une classe par opérateur ; une route de confirmation qui vérifie la signature et le montant ; le cas d'un paiement confirmé après expiration (à rembourser, ou à accepter si le stock existe encore) ; vérifier auprès de l'opérateur avant de fermer un paiement en attente |
| SMS, WhatsApp | Interface `Notifier` ; canaux `sms` et `whatsapp` dans la table `notifications` | Une classe par canal, ajoutée à `NotifierFactory` |
| Météo | Région et commune de chaque producteur | Coordonnées des communes (migration), interface `WeatherProvider`, encart sur l'accueil producteur |
| Statistiques | Page `/admin/ventes` ; `historique_produits` (prix et stock à chaque changement, vente et retour compris), `historique_statuts`, `commandes` | Pages par espace, export |
| Messages, portefeuille | Faits : `Message`, `MessageService`, `Views/messages/`, `Payment::movements`, `Payout` | Photos dans les messages, si besoin |
| Intelligence artificielle | Les mêmes historiques, et `consultations` ; les recommandations suivent aujourd'hui une règle simple (`Product::recommended`) | Interface par usage (prix conseillé, prévision de la demande…), appelée depuis un service |
