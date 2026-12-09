-- =========================================
-- MIGRATION : SYSTÈME DE COMPTES VENDEURS
-- =========================================
-- Ajoute le rôle "vendeur", les champs boutique/vendeur sur utilisateur,
-- la relation produit -> vendeur et le statut actif/inactif des produits.
-- Idempotente : peut être relancée sans casser l'existant.

-- 1. Rôle vendeur
INSERT IGNORE INTO roleUtilisateur (libelle) VALUES ('vendeur');

-- 2. Champs vendeur / boutique sur la table utilisateur
ALTER TABLE utilisateur
    ADD COLUMN telephone VARCHAR(20) NULL AFTER email,
    ADD COLUMN boutiqueNom VARCHAR(100) NULL AFTER telephone,
    ADD COLUMN boutiqueDescription TEXT NULL AFTER boutiqueNom,
    ADD COLUMN boutiqueAdresse VARCHAR(255) NULL AFTER boutiqueDescription,
    ADD COLUMN boutiqueLogo VARCHAR(255) NULL AFTER boutiqueAdresse,
    ADD COLUMN statutVendeur ENUM('EN_ATTENTE','ACTIF','SUSPENDU') NULL AFTER boutiqueLogo;

-- 3. Relation produit -> vendeur + statut actif
ALTER TABLE produit
    ADD COLUMN idVendeur INT NULL AFTER dateCreation,
    ADD COLUMN actif TINYINT(1) NOT NULL DEFAULT 1 AFTER idVendeur,
    ADD CONSTRAINT fk_produit_vendeur FOREIGN KEY (idVendeur)
        REFERENCES utilisateur(idUtilisateur) ON DELETE SET NULL;