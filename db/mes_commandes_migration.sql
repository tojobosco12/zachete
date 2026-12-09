-- =========================================
-- MIGRATION : table commande - livraison
-- Ajoute le lieu de livraison, les coordonnées et le statut de livraison.
-- Import : mysql -uroot --default-character-set=utf8mb4 bosco < db/mes_commandes_migration.sql
-- =========================================

ALTER TABLE commande
    ADD COLUMN lieuLivraison TEXT NULL AFTER statut,
    ADD COLUMN coordonneesLivraison VARCHAR(60) NULL AFTER lieuLivraison,
    ADD COLUMN statutLivraison ENUM('EN_ATTENTE','LIVRAISON_EN_COURS','LIVREE') NOT NULL DEFAULT 'EN_ATTENTE' AFTER coordonneesLivraison;