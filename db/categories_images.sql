-- =========================================
-- IMAGES DES CATÉGORIES PRINCIPALES (ZACHÈTE)
-- Associe une image aux 17 catégories principales.
-- IMPORTANT : importer avec l'encodage UTF-8 :
--   mysql -uroot --default-character-set=utf8mb4 bosco < categories_images.sql
-- =========================================

UPDATE categorie SET urlPhoto = 'uploads/categories/vetements.jpg'            WHERE idCategorie = 1;
UPDATE categorie SET urlPhoto = 'uploads/categories/chaussures.jpg'           WHERE idCategorie = 2;
UPDATE categorie SET urlPhoto = 'uploads/categories/produits-cosmetiques.jpg' WHERE idCategorie = 3;
UPDATE categorie SET urlPhoto = 'uploads/categories/jouets-jeux.jpg'          WHERE idCategorie = 4;
UPDATE categorie SET urlPhoto = 'uploads/categories/materiel-cuisine.jpg'     WHERE idCategorie = 5;
UPDATE categorie SET urlPhoto = 'uploads/categories/produits-menagers.jpg'    WHERE idCategorie = 6;
UPDATE categorie SET urlPhoto = 'uploads/categories/mobilier.jpg'             WHERE idCategorie = 7;
UPDATE categorie SET urlPhoto = 'uploads/categories/appareils-electroniques.jpg' WHERE idCategorie = 8;
UPDATE categorie SET urlPhoto = 'uploads/categories/appareils-menagers.jpg'   WHERE idCategorie = 9;
UPDATE categorie SET urlPhoto = 'uploads/categories/produits-animaliers.jpg'  WHERE idCategorie = 10;
UPDATE categorie SET urlPhoto = 'uploads/categories/informatique-accessoires.jpg' WHERE idCategorie = 11;
UPDATE categorie SET urlPhoto = 'uploads/categories/livres-fournitures.jpg'   WHERE idCategorie = 12;
UPDATE categorie SET urlPhoto = 'uploads/categories/sport-loisirs.jpg'        WHERE idCategorie = 13;
UPDATE categorie SET urlPhoto = 'uploads/categories/bijoux-accessoires.jpg'   WHERE idCategorie = 14;
UPDATE categorie SET urlPhoto = 'uploads/categories/automobile-moto.jpg'      WHERE idCategorie = 15;
UPDATE categorie SET urlPhoto = 'uploads/categories/jardinage-exterieur.jpg'  WHERE idCategorie = 16;
UPDATE categorie SET urlPhoto = 'uploads/categories/bebe-enfant.jpg'          WHERE idCategorie = 17;