-- =========================================
-- SEED CATÉGORIES PAR DÉFAUT (ZACHÈTE)
-- IMPORTANT : importer avec l'encodage UTF-8, sinon les accents sont corrompus :
--   mysql -uroot --default-character-set=utf8mb4 bosco < categories_seed.sql
-- Remplace définitivement les anciennes catégories.
-- 17 catégories principales + sous-catégories types.
-- Ids explicites (table vide) pour un seed déterministe.
-- =========================================

-- Nettoyage : on supprime les liaisons orphelines puis les catégories
DELETE FROM categorieProduit;
DELETE FROM categorie;

-- =========================================
-- 1. CATÉGORIES PRINCIPALES (idCategorieParent = NULL)
-- =========================================
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(1,  'Vêtements',                    NULL, NULL, NULL, 1),
(2,  'Chaussures',                   NULL, NULL, NULL, 1),
(3,  'Produits cosmétiques',         NULL, NULL, NULL, 1),
(4,  'Jouets et jeux',               NULL, NULL, NULL, 1),
(5,  'Matériel de cuisine',          NULL, NULL, NULL, 1),
(6,  'Produits ménagers',            NULL, NULL, NULL, 1),
(7,  'Mobilier',                     NULL, NULL, NULL, 1),
(8,  'Appareils électroniques',      NULL, NULL, NULL, 1),
(9,  'Appareils ménagers',           NULL, NULL, NULL, 1),
(10, 'Produits animaliers',          NULL, NULL, NULL, 1),
(11, 'Informatique et accessoires',  NULL, NULL, NULL, 1),
(12, 'Livres et fournitures',        NULL, NULL, NULL, 1),
(13, 'Sport et loisirs',             NULL, NULL, NULL, 1),
(14, 'Bijoux et accessoires',        NULL, NULL, NULL, 1),
(15, 'Automobile et moto',           NULL, NULL, NULL, 1),
(16, 'Jardinage et extérieur',       NULL, NULL, NULL, 1),
(17, 'Bébé et enfant',               NULL, NULL, NULL, 1);

-- =========================================
-- 2. SOUS-CATÉGORIES (idCategorieParent = id du parent)
-- =========================================
-- Vêtements (1)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(18, 'T-shirts et débardeurs', NULL, NULL, 1, 1),
(19, 'Chemises',               NULL, NULL, 1, 1),
(20, 'Pantalons et jeans',     NULL, NULL, 1, 1),
(21, 'Robes et jupes',         NULL, NULL, 1, 1),
(22, 'Vestes et manteaux',     NULL, NULL, 1, 1);

-- Chaussures (2)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(23, 'Baskets et sneakers',     NULL, NULL, 2, 1),
(24, 'Chaussures de ville',     NULL, NULL, 2, 1),
(25, 'Bottes',                  NULL, NULL, 2, 1),
(26, 'Sandales',                NULL, NULL, 2, 1),
(27, 'Chaussons',               NULL, NULL, 2, 1);

-- Produits cosmétiques (3)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(28, 'Soins du visage',  NULL, NULL, 3, 1),
(29, 'Maquillage',       NULL, NULL, 3, 1),
(30, 'Parfums',          NULL, NULL, 3, 1),
(31, 'Soins des cheveux',NULL, NULL, 3, 1);

-- Jouets et jeux (4)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(32, 'Jeux de société',   NULL, NULL, 4, 1),
(33, 'Figurines',         NULL, NULL, 4, 1),
(34, 'Jeux d''extérieur', NULL, NULL, 4, 1),
(35, 'Peluches et poupées', NULL, NULL, 4, 1);

-- Matériel de cuisine (5)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(36, 'Batteries de cuisine', NULL, NULL, 5, 1),
(37, 'Petits appareils',     NULL, NULL, 5, 1),
(38, 'Vaisselle',            NULL, NULL, 5, 1),
(39, 'Ustensiles',           NULL, NULL, 5, 1);

-- Produits ménagers (6)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(40, 'Nettoyants',        NULL, NULL, 6, 1),
(41, 'Lessives',          NULL, NULL, 6, 1),
(42, 'Désodorisants',     NULL, NULL, 6, 1),
(43, 'Sacs et rangement', NULL, NULL, 6, 1);

-- Mobilier (7)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(44, 'Canapés',          NULL, NULL, 7, 1),
(45, 'Tables et chaises',NULL, NULL, 7, 1),
(46, 'Lits',             NULL, NULL, 7, 1),
(47, 'Armoires',         NULL, NULL, 7, 1),
(48, 'Étagères',         NULL, NULL, 7, 1);

-- Appareils électroniques (8)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(49, 'Smartphones',        NULL, NULL, 8, 1),
(50, 'Télévisions',        NULL, NULL, 8, 1),
(51, 'Audio et casques',   NULL, NULL, 8, 1),
(52, 'Montres connectées', NULL, NULL, 8, 1);

-- Appareils ménagers (9)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(53, 'Aspirateurs',      NULL, NULL, 9, 1),
(54, 'Réfrigérateurs',   NULL, NULL, 9, 1),
(55, 'Machines à laver', NULL, NULL, 9, 1),
(56, 'Cuisinières',      NULL, NULL, 9, 1);

-- Produits animaliers (10)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(57, 'Alimentation animale',  NULL, NULL, 10, 1),
(58, 'Jouets pour animaux',   NULL, NULL, 10, 1),
(59, 'Accessoires',           NULL, NULL, 10, 1),
(60, 'Santé animale',         NULL, NULL, 10, 1);

-- Informatique et accessoires (11)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(61, 'Ordinateurs portables',   NULL, NULL, 11, 1),
(62, 'Composants',              NULL, NULL, 11, 1),
(63, 'Périphériques',           NULL, NULL, 11, 1),
(64, 'Accessoires informatiques', NULL, NULL, 11, 1);

-- Livres et fournitures (12)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(65, 'Livres',              NULL, NULL, 12, 1),
(66, 'Fournitures scolaires', NULL, NULL, 12, 1),
(67, 'Papeterie',           NULL, NULL, 12, 1);

-- Sport et loisirs (13)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(68, 'Équipement de sport', NULL, NULL, 13, 1),
(69, 'Vêtements de sport',  NULL, NULL, 13, 1),
(70, 'Camping',             NULL, NULL, 13, 1),
(71, 'Fitness',             NULL, NULL, 13, 1);

-- Bijoux et accessoires (14)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(72, 'Bagues',    NULL, NULL, 14, 1),
(73, 'Bracelets', NULL, NULL, 14, 1),
(74, 'Colliers',  NULL, NULL, 14, 1),
(75, 'Montres',   NULL, NULL, 14, 1);

-- Automobile et moto (15)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(76, 'Accessoires auto',    NULL, NULL, 15, 1),
(77, 'Accessoires moto',    NULL, NULL, 15, 1),
(78, 'Entretien et huiles', NULL, NULL, 15, 1);

-- Jardinage et extérieur (16)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(79, 'Outils de jardin',     NULL, NULL, 16, 1),
(80, 'Plantes et graines',   NULL, NULL, 16, 1),
(81, 'Mobilier d''extérieur', NULL, NULL, 16, 1),
(82, 'Arrosage',             NULL, NULL, 16, 1);

-- Bébé et enfant (17)
INSERT INTO categorie (idCategorie, libelle, description, urlPhoto, idCategorieParent, actif) VALUES
(83, 'Poussettes',       NULL, NULL, 17, 1),
(84, 'Lits bébé',        NULL, NULL, 17, 1),
(85, 'Vêtements bébé',   NULL, NULL, 17, 1),
(86, 'Alimentation bébé', NULL, NULL, 17, 1);