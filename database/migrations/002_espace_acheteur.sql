-- Espace acheteur : régions, promotions, favoris, panier, produits consultés, photo de profil.
ALTER TABLE produits
  ADD COLUMN bio TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Déclaré par le producteur' AFTER description,
  ADD COLUMN prix_barre INT UNSIGNED NULL COMMENT 'Prix avant promotion ; NULL = pas de promotion' AFTER prix_unitaire;

-- Ancien prix copié à la commande : sert à calculer les économies de l'acheteur.
ALTER TABLE lignes_commande ADD COLUMN prix_barre INT UNSIGNED NULL AFTER prix_unitaire;

-- Région administrative. L'ancienne « zone » est conservée.
ALTER TABLE producteurs ADD COLUMN region VARCHAR(30) NOT NULL DEFAULT 'Thiès' AFTER utilisateur_id, ADD KEY idx_producteurs_region (region);
UPDATE producteurs SET region = 'Louga' WHERE commune IN ('Potou', 'Léona', 'Lompoul', 'Kébémer', 'Louga');
UPDATE producteurs SET region = 'Dakar' WHERE commune IN ('Rufisque', 'Bargny', 'Sangalkam', 'Bambilor', 'Diamniadio');

ALTER TABLE utilisateurs ADD COLUMN photo VARCHAR(255) NULL COMMENT 'Chemin relatif dans public/uploads' AFTER nom;

ALTER TABLE notifications ADD COLUMN lu_le DATETIME NULL;

CREATE TABLE favoris (
  utilisateur_id  INT UNSIGNED NOT NULL,
  produit_id      INT UNSIGNED NOT NULL,
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, produit_id),
  CONSTRAINT fk_favoris_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id),
  CONSTRAINT fk_favoris_produit     FOREIGN KEY (produit_id)     REFERENCES produits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE consultations (
  utilisateur_id  INT UNSIGNED NOT NULL,
  produit_id      INT UNSIGNED NOT NULL,
  vu_le           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, produit_id),
  KEY idx_consultations_recentes (utilisateur_id, vu_le),
  CONSTRAINT fk_consultations_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id),
  CONSTRAINT fk_consultations_produit     FOREIGN KEY (produit_id)     REFERENCES produits (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE panier_lignes (
  utilisateur_id  INT UNSIGNED NOT NULL,
  produit_id      INT UNSIGNED NOT NULL,
  quantite        INT UNSIGNED NOT NULL,
  cree_le         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (utilisateur_id, produit_id),
  CONSTRAINT fk_panier_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id),
  CONSTRAINT fk_panier_produit     FOREIGN KEY (produit_id)     REFERENCES produits (id),
  CONSTRAINT chk_panier_quantite   CHECK (quantite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
