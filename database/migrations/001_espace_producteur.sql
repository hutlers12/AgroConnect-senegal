-- Étape 4 : espace producteur.
-- « hors_ligne » = choix du producteur ; « suspendu » reste réservé à l'administrateur.
ALTER TABLE produits
  MODIFY statut ENUM('actif','hors_ligne','suspendu','supprime') NOT NULL DEFAULT 'actif'
  COMMENT 'hors_ligne = masqué par le producteur ; suspendu = par l''admin ; supprime = suppression logique';

-- Prix et stock au fil du temps. À enregistrer dès maintenant : ces données, utiles aux
-- statistiques et aux futurs modules d'IA, ne pourraient pas être reconstituées plus tard.
CREATE TABLE historique_produits (
  id                   BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  produit_id           INT UNSIGNED NOT NULL,
  utilisateur_id       INT UNSIGNED NULL COMMENT 'NULL = action du système',
  action               ENUM('publication','modification','hors_ligne','en_ligne','suppression') NOT NULL,
  prix_unitaire        INT UNSIGNED NOT NULL,
  quantite_disponible  INT UNSIGNED NOT NULL,
  unite                ENUM('kg','sac','caisse') NOT NULL,
  cree_le              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_historique_produits (produit_id, cree_le),
  CONSTRAINT fk_historique_produits_produit     FOREIGN KEY (produit_id)     REFERENCES produits (id),
  CONSTRAINT fk_historique_produits_utilisateur FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
