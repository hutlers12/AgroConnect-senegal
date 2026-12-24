-- =====================================================================
-- AgroConnect Sénégal — schéma de base de données (étape 1)
-- Compatible MySQL 8.0.16+ et MariaDB 10.6+ (contraintes CHECK actives).
-- Montants en FCFA entiers (INT UNSIGNED). Dates en UTC (= heure du Sénégal).
-- Pour repartir de zéro en développement : DROP DATABASE puis CREATE DATABASE.
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- Comptes
-- ---------------------------------------------------------------------
CREATE TABLE utilisateurs (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                VARCHAR(120) NOT NULL,
  telephone          CHAR(9)      NOT NULL COMMENT 'Forme canonique : 9 chiffres (ex. 771234567)',
  mot_de_passe_hash  VARCHAR(255) NOT NULL,
  role               ENUM('acheteur','producteur','admin') NOT NULL,
  statut             ENUM('actif','suspendu') NOT NULL DEFAULT 'actif',
  cree_le            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  maj_le             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_utilisateurs_telephone (telephone),
  CONSTRAINT chk_utilisateurs_telephone CHECK (telephone REGEXP '^(70|75|76|77|78)[0-9]{7}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE producteurs (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id     INT UNSIGNED NOT NULL,
  zone               VARCHAR(60)  NOT NULL COMMENT 'Zone de production (ex. Thiès, Niayes)',
  commune            VARCHAR(80)  NOT NULL,
  village            VARCHAR(80)  NULL,
  cultures           VARCHAR(255) NOT NULL,
  statut_validation  ENUM('en_attente','valide','refuse','suspendu') NOT NULL DEFAULT 'en_attente',
  motif_refus        VARCHAR(255) NULL,
  valide_le          DATETIME NULL,
  valide_par         INT UNSIGNED NULL,
  cree_le            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_producteurs_utilisateur (utilisateur_id),
  KEY idx_producteurs_statut (statut_validation),
  KEY idx_producteurs_zone (zone, commune),
  CONSTRAINT fk_producteurs_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id),
  CONSTRAINT fk_producteurs_valide_par  FOREIGN KEY (valide_par)     REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Catalogue
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom    VARCHAR(60)  NOT NULL,
  ordre  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  actif  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categories_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE produits (
  id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  producteur_id       INT UNSIGNED NOT NULL,
  categorie_id        INT UNSIGNED NOT NULL,
  nom                 VARCHAR(120) NOT NULL,
  description         TEXT NULL,
  photo               VARCHAR(255) NULL COMMENT 'Chemin relatif dans public/uploads ; NULL = image par défaut',
  quantite_disponible INT UNSIGNED NOT NULL DEFAULT 0,
  quantite_reservee   INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Réservée pendant un paiement en cours (15 min)',
  unite               ENUM('kg','sac','caisse') NOT NULL DEFAULT 'kg',
  prix_unitaire       INT UNSIGNED NOT NULL COMMENT 'FCFA par unité',
  date_disponibilite  DATE NOT NULL,
  statut              ENUM('actif','suspendu','supprime') NOT NULL DEFAULT 'actif' COMMENT 'supprime = suppression logique',
  cree_le             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  maj_le              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_produits_producteur (producteur_id, statut),
  KEY idx_produits_categorie (categorie_id),
  KEY idx_produits_visibilite (statut, quantite_disponible),
  KEY idx_produits_nom (nom),
  CONSTRAINT fk_produits_producteur FOREIGN KEY (producteur_id) REFERENCES producteurs (id),
  CONSTRAINT fk_produits_categorie  FOREIGN KEY (categorie_id)  REFERENCES categories (id),
  CONSTRAINT chk_produits_prix      CHECK (prix_unitaire > 0),
  CONSTRAINT chk_produits_reserve   CHECK (quantite_reservee <= quantite_disponible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Livraison par zone
-- ---------------------------------------------------------------------
CREATE TABLE zones_livraison (
  id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom    VARCHAR(80)  NOT NULL,
  tarif  INT UNSIGNED NOT NULL COMMENT 'FCFA, facturé une seule fois par panier',
  actif  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_zones_nom (nom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE creneaux_livraison (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  libelle      VARCHAR(40) NOT NULL,
  heure_debut  TIME NOT NULL,
  heure_fin    TIME NOT NULL,
  actif        TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_creneaux (heure_debut, heure_fin),
  CONSTRAINT chk_creneaux_ordre CHECK (heure_fin > heure_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Commandes : 1 checkout (panier validé, payé en une fois)
--             → 1 commande par producteur (RG2)
-- ---------------------------------------------------------------------
CREATE TABLE checkouts (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  acheteur_id      INT UNSIGNED NOT NULL,
  zone_id          INT UNSIGNED NOT NULL,
  creneau_id       INT UNSIGNED NOT NULL,
  date_livraison   DATE NOT NULL,
  adresse          VARCHAR(255) NOT NULL,
  sous_total       INT UNSIGNED NOT NULL COMMENT 'Somme des produits',
  frais_livraison  INT UNSIGNED NOT NULL COMMENT 'Tarif de la zone, une seule fois',
  total            INT UNSIGNED NOT NULL,
  statut           ENUM('en_attente_paiement','paye','echoue','expire','annule') NOT NULL DEFAULT 'en_attente_paiement',
  expire_le        DATETIME NOT NULL COMMENT 'Fin de la réservation de stock',
  cree_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  maj_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_checkouts_acheteur (acheteur_id, cree_le),
  KEY idx_checkouts_expiration (statut, expire_le),
  CONSTRAINT fk_checkouts_acheteur FOREIGN KEY (acheteur_id) REFERENCES utilisateurs (id),
  CONSTRAINT fk_checkouts_zone     FOREIGN KEY (zone_id)     REFERENCES zones_livraison (id),
  CONSTRAINT fk_checkouts_creneau  FOREIGN KEY (creneau_id)  REFERENCES creneaux_livraison (id),
  CONSTRAINT chk_checkouts_total   CHECK (total = sous_total + frais_livraison)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE commandes (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  checkout_id      INT UNSIGNED NOT NULL,
  acheteur_id      INT UNSIGNED NOT NULL,
  producteur_id    INT UNSIGNED NOT NULL,
  sous_total       INT UNSIGNED NOT NULL COMMENT 'Produits de ce producteur',
  frais_livraison  INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Porté par la première commande du checkout, 0 sur les autres',
  total            INT UNSIGNED NOT NULL,
  taux_commission  DECIMAL(5,2) NOT NULL COMMENT 'Taux figé à la création (ex. 8.00)',
  commission       INT UNSIGNED NOT NULL COMMENT 'Calculée sur sous_total uniquement',
  net_producteur   INT UNSIGNED NOT NULL,
  statut           ENUM('en_attente_paiement','payee','confirmee','prete','remise_livreur','livree','annulee','litige')
                   NOT NULL DEFAULT 'en_attente_paiement',
  cree_le          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  maj_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_commandes_checkout_producteur (checkout_id, producteur_id),
  KEY idx_commandes_producteur (producteur_id, statut),
  KEY idx_commandes_acheteur (acheteur_id, cree_le),
  CONSTRAINT fk_commandes_checkout   FOREIGN KEY (checkout_id)   REFERENCES checkouts (id),
  CONSTRAINT fk_commandes_acheteur   FOREIGN KEY (acheteur_id)   REFERENCES utilisateurs (id),
  CONSTRAINT fk_commandes_producteur FOREIGN KEY (producteur_id) REFERENCES producteurs (id),
  CONSTRAINT chk_commandes_total     CHECK (total = sous_total + frais_livraison),
  CONSTRAINT chk_commandes_net       CHECK (commission + net_producteur = sous_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE lignes_commande (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  commande_id    INT UNSIGNED NOT NULL,
  produit_id     INT UNSIGNED NOT NULL,
  nom_produit    VARCHAR(120) NOT NULL COMMENT 'Copie du nom au moment de la commande',
  unite          ENUM('kg','sac','caisse') NOT NULL,
  quantite       INT UNSIGNED NOT NULL,
  prix_unitaire  INT UNSIGNED NOT NULL COMMENT 'Prix figé au moment de la commande',
  total_ligne    INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lignes_commande (commande_id),
  KEY idx_lignes_produit (produit_id),
  CONSTRAINT fk_lignes_commande FOREIGN KEY (commande_id) REFERENCES commandes (id),
  CONSTRAINT fk_lignes_produit  FOREIGN KEY (produit_id)  REFERENCES produits (id),
  CONSTRAINT chk_lignes_quantite CHECK (quantite > 0),
  CONSTRAINT chk_lignes_total    CHECK (total_ligne = quantite * prix_unitaire)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Paiement (un paiement pour tout le checkout) et stock
-- ---------------------------------------------------------------------
CREATE TABLE paiements (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  checkout_id          INT UNSIGNED NOT NULL,
  fournisseur          VARCHAR(30) NOT NULL COMMENT 'Adaptateur technique : fake, wave, orange_money, paytech…',
  operateur            ENUM('wave','orange_money','free_money') NOT NULL COMMENT 'Choix de l''acheteur',
  telephone_paiement   CHAR(9) NOT NULL,
  reference_interne    VARCHAR(40) NOT NULL,
  reference_operateur  VARCHAR(80) NULL COMMENT 'Unique : garantit l''idempotence des callbacks',
  montant              INT UNSIGNED NOT NULL,
  statut               ENUM('initie','en_attente','reussi','echoue','expire') NOT NULL DEFAULT 'initie',
  reponse_brute        TEXT NULL COMMENT 'Dernière réponse de l''opérateur (JSON), pour audit',
  cree_le              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  maj_le               DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_paiements_reference_interne (reference_interne),
  UNIQUE KEY uq_paiements_reference_operateur (reference_operateur),
  KEY idx_paiements_checkout (checkout_id, statut),
  CONSTRAINT fk_paiements_checkout FOREIGN KEY (checkout_id) REFERENCES checkouts (id),
  CONSTRAINT chk_paiements_montant CHECK (montant > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservations_stock (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  checkout_id  INT UNSIGNED NOT NULL,
  produit_id   INT UNSIGNED NOT NULL,
  quantite     INT UNSIGNED NOT NULL,
  expire_le    DATETIME NOT NULL,
  statut       ENUM('active','confirmee','liberee') NOT NULL DEFAULT 'active',
  cree_le      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reservations (checkout_id, produit_id),
  KEY idx_reservations_expiration (statut, expire_le),
  CONSTRAINT fk_reservations_checkout FOREIGN KEY (checkout_id) REFERENCES checkouts (id),
  CONSTRAINT fk_reservations_produit  FOREIGN KEY (produit_id)  REFERENCES produits (id),
  CONSTRAINT chk_reservations_quantite CHECK (quantite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Suivi, avis, argent à reverser, litiges
-- ---------------------------------------------------------------------
CREATE TABLE historique_statuts (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  commande_id     INT UNSIGNED NOT NULL,
  ancien_statut   VARCHAR(30) NULL,
  nouveau_statut  VARCHAR(30) NOT NULL,
  utilisateur_id  INT UNSIGNED NULL COMMENT 'NULL = action du système (callback de paiement…)',
  commentaire     VARCHAR(255) NULL,
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historique_commande (commande_id, cree_le),
  CONSTRAINT fk_historique_commande    FOREIGN KEY (commande_id)    REFERENCES commandes (id),
  CONSTRAINT fk_historique_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avis (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  commande_id    INT UNSIGNED NOT NULL,
  acheteur_id    INT UNSIGNED NOT NULL,
  producteur_id  INT UNSIGNED NOT NULL,
  note           TINYINT UNSIGNED NOT NULL,
  commentaire    VARCHAR(500) NULL,
  cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_avis_commande (commande_id),
  KEY idx_avis_producteur (producteur_id),
  CONSTRAINT fk_avis_commande    FOREIGN KEY (commande_id)   REFERENCES commandes (id),
  CONSTRAINT fk_avis_acheteur    FOREIGN KEY (acheteur_id)   REFERENCES utilisateurs (id),
  CONSTRAINT fk_avis_producteur  FOREIGN KEY (producteur_id) REFERENCES producteurs (id),
  CONSTRAINT chk_avis_note       CHECK (note BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reversements (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  producteur_id        INT UNSIGNED NOT NULL,
  commande_id          INT UNSIGNED NOT NULL,
  montant              INT UNSIGNED NOT NULL,
  statut               ENUM('a_reverser','reverse','annule') NOT NULL DEFAULT 'a_reverser',
  reference_transfert  VARCHAR(80) NULL,
  cree_le              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reverse_le           DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_reversements_commande (commande_id),
  KEY idx_reversements_producteur (producteur_id, statut),
  CONSTRAINT fk_reversements_producteur FOREIGN KEY (producteur_id) REFERENCES producteurs (id),
  CONSTRAINT fk_reversements_commande   FOREIGN KEY (commande_id)   REFERENCES commandes (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE remboursements (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  commande_id  INT UNSIGNED NOT NULL,
  paiement_id  INT UNSIGNED NOT NULL,
  montant      INT UNSIGNED NOT NULL,
  motif        VARCHAR(255) NOT NULL,
  admin_id     INT UNSIGNED NOT NULL,
  cree_le      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_remboursements_commande (commande_id),
  CONSTRAINT fk_remboursements_commande FOREIGN KEY (commande_id) REFERENCES commandes (id),
  CONSTRAINT fk_remboursements_paiement FOREIGN KEY (paiement_id) REFERENCES paiements (id),
  CONSTRAINT fk_remboursements_admin    FOREIGN KEY (admin_id)    REFERENCES utilisateurs (id),
  CONSTRAINT chk_remboursements_montant CHECK (montant > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE litiges (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  commande_id  INT UNSIGNED NOT NULL,
  ouvert_par   INT UNSIGNED NOT NULL,
  motif        VARCHAR(500) NOT NULL,
  statut       ENUM('ouvert','en_cours','resolu','rejete') NOT NULL DEFAULT 'ouvert',
  resolution   TEXT NULL,
  traite_par   INT UNSIGNED NULL,
  cree_le      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolu_le    DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_litiges_statut (statut),
  CONSTRAINT fk_litiges_commande   FOREIGN KEY (commande_id) REFERENCES commandes (id),
  CONSTRAINT fk_litiges_ouvert_par FOREIGN KEY (ouvert_par)  REFERENCES utilisateurs (id),
  CONSTRAINT fk_litiges_traite_par FOREIGN KEY (traite_par)  REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Paramètres, notifications, sécurité
-- ---------------------------------------------------------------------
CREATE TABLE parametres (
  cle          VARCHAR(60)  NOT NULL,
  valeur       VARCHAR(255) NOT NULL,
  description  VARCHAR(255) NULL,
  maj_le       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (cle)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  utilisateur_id  INT UNSIGNED NULL,
  canal           ENUM('log','sms','whatsapp','email') NOT NULL DEFAULT 'log',
  sujet           VARCHAR(120) NOT NULL,
  message         TEXT NOT NULL,
  statut          ENUM('en_attente','envoye','echec') NOT NULL DEFAULT 'en_attente',
  erreur          VARCHAR(255) NULL,
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_statut (statut, cree_le),
  CONSTRAINT fk_notifications_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tentatives_connexion (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  telephone  CHAR(9) NOT NULL,
  ip         VARCHAR(45) NOT NULL,
  cree_le    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tentatives_tel_ip (telephone, ip, cree_le),
  KEY idx_tentatives_ip (ip, cree_le)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
