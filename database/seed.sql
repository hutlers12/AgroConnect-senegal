-- =====================================================================
-- Données de démonstration — NE PAS charger en production.
-- Mots de passe : admin = Admin@2026 ; tous les autres comptes = Test@2026
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO parametres (cle, valeur, description) VALUES
 ('taux_commission',          '8',  'Commission de la plateforme en % (hypothèse de départ : 5 à 10 %)'),
 ('reservation_minutes',      '15', 'Durée de réservation du stock pendant le paiement'),
 ('livraison_jours_max',      '3',  'Nombre de jours maximum entre la commande et la livraison');

INSERT INTO categories (id, nom, ordre) VALUES
 (1, 'Légumes', 1), (2, 'Fruits', 2), (3, 'Tubercules', 3), (4, 'Céréales', 4), (5, 'Épices', 5);

-- Tarifs indicatifs : à valider avec le livreur partenaire.
INSERT INTO zones_livraison (id, nom, tarif) VALUES
 (1, 'Plateau / Médina',        1500),
 (2, 'Sacré-Cœur / Mermoz',     1500),
 (3, 'Almadies / Ngor',         2500),
 (4, 'Parcelles Assainies',     2000),
 (5, 'Pikine',                  2000),
 (6, 'Guédiawaye',              2500),
 (7, 'Rufisque',                3000);

INSERT INTO creneaux_livraison (id, libelle, heure_debut, heure_fin) VALUES
 (1, '8h – 11h',  '08:00:00', '11:00:00'),
 (2, '11h – 14h', '11:00:00', '14:00:00'),
 (3, '14h – 17h', '14:00:00', '17:00:00');

-- Utilisateurs ----------------------------------------------------------
INSERT INTO utilisateurs (id, nom, telephone, mot_de_passe_hash, role) VALUES
 (1, 'Administrateur',      '770000000', '$2y$10$PL56fzRZGfGyzgz4b0oP8OsIbnegZKVHJA3xg0hcQdAVG4ClTWkQa', 'admin'),
 (2, 'Awa Ndiaye',          '771000001', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'producteur'),
 (3, 'Moussa Diop',         '771000002', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'producteur'),
 (4, 'GIE Pout Vert',       '771000003', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'producteur'),
 (5, 'Mamadou Ba',          '771000004', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'producteur'),
 (6, 'Coumba Diallo',       '771000005', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'producteur'),
 (7, 'Restaurant Chez Fatou','772000001','$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'acheteur'),
 (8, 'Boutique Médina',     '772000002', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'acheteur'),
 (9, 'Ménage Diouf',        '772000003', '$2y$10$ZNt2gZyblFYmezOlJ5zSUeNmx488zuqQb8PcqTRWpD6G/x17HHoZq',  'acheteur');

-- Producteurs : 3 validés, 2 en attente (comme le tableau de bord de la maquette)
INSERT INTO producteurs (id, utilisateur_id, zone, commune, village, cultures, statut_validation, valide_le, valide_par) VALUES
 (1, 2, 'Thiès',  'Notto',    NULL,       'Tomate, piment, carotte',  'valide',     NOW(), 1),
 (2, 3, 'Niayes', 'Potou',    NULL,       'Oignon, pomme de terre',   'valide',     NOW(), 1),
 (3, 4, 'Thiès',  'Pout',     NULL,       'Mangue, patate douce',     'valide',     NOW(), 1),
 (4, 5, 'Niayes', 'Kayar',    NULL,       'Chou, oignon',             'en_attente', NULL,  NULL),
 (5, 6, 'Thiès',  'Khombole', NULL,       'Arachide, niébé',          'en_attente', NULL,  NULL);

-- Produits (Carottes à 0 kg = épuisé, donc invisible côté acheteur)
INSERT INTO produits (producteur_id, categorie_id, nom, description, quantite_disponible, unite, prix_unitaire, date_disponibilite) VALUES
 (1, 1, 'Tomates fraîches', 'Cultivées à Notto, sans produits chimiques.', 350, 'kg',     600,  '2026-12-14'),
 (1, 5, 'Piment local',     'Piment fort, récolte récente.',                 60, 'kg',    1200,  '2026-12-14'),
 (1, 1, 'Carottes',         'Carottes croquantes.',                           0, 'kg',     500,  '2026-12-10'),
 (2, 1, 'Oignons de Potou', 'Oignons de conservation, calibre moyen.',      800, 'kg',     450,  '2026-12-12'),
 (2, 3, 'Pommes de terre',  'Pommes de terre des Niayes.',                  500, 'kg',     400,  '2026-12-12'),
 (3, 2, 'Mangues Kent',     'Mangues Kent mûres à point, caisse de 10 kg.',  40, 'caisse', 9000, '2026-12-15'),
 (3, 3, 'Patates douces',   'Patate douce à chair orange.',                 120, 'kg',     350,  '2026-12-15'),
 (2, 1, 'Choux',            'Choux pommés.',                                 90, 'kg',     300,  '2026-12-13');
