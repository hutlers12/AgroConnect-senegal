-- Commandes, paiement, litiges et messages entre acheteur et producteur.
ALTER TABLE historique_produits
  MODIFY action ENUM('publication','modification','hors_ligne','en_ligne','suppression','vente','retour') NOT NULL;

-- Une conversation = un acheteur et un producteur.
CREATE TABLE messages (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  acheteur_id    INT UNSIGNED NOT NULL,
  producteur_id  INT UNSIGNED NOT NULL,
  auteur_id      INT UNSIGNED NOT NULL,
  texte          VARCHAR(1000) NOT NULL,
  lu_le          DATETIME NULL,
  cree_le        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_messages_conversation (acheteur_id, producteur_id, id),
  KEY idx_messages_producteur (producteur_id, lu_le),
  KEY idx_messages_auteur (auteur_id, cree_le),
  CONSTRAINT fk_messages_acheteur   FOREIGN KEY (acheteur_id)   REFERENCES utilisateurs (id),
  CONSTRAINT fk_messages_producteur FOREIGN KEY (producteur_id) REFERENCES producteurs (id),
  CONSTRAINT fk_messages_auteur     FOREIGN KEY (auteur_id)     REFERENCES utilisateurs (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Avant cette version, seules les données de démonstration avaient des commandes, sans paiement enregistré.
INSERT INTO paiements (checkout_id, fournisseur, operateur, telephone_paiement, reference_interne, montant, statut, cree_le)
SELECT k.id, 'fake', 'wave', u.telephone, CONCAT('DEMO-', k.id), k.total, 'reussi', k.cree_le
FROM checkouts k JOIN utilisateurs u ON u.id = k.acheteur_id
WHERE k.statut = 'paye' AND k.total > 0 AND NOT EXISTS (SELECT 1 FROM paiements p WHERE p.checkout_id = k.id);
