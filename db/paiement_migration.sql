-- =========================================
-- MIGRATION : table paiement
-- Ajout des opérateurs Mobile Money (Mvola, Airtel Money, Orange Money)
-- et des colonnes téléphone + référence de transaction (future API).
-- Import : mysql -uroot --default-character-set=utf8mb4 bosco < db/paiement_migration.sql
-- =========================================

ALTER TABLE paiement
    MODIFY modePaiement ENUM('CARTE','MOBILE_MONEY','VIREMENT','ESPECES','MVOLA','AIRTEL_MONEY','ORANGE_MONEY') NOT NULL,
    ADD COLUMN numeroTelephone VARCHAR(20) NULL AFTER modePaiement,
    ADD COLUMN referenceTransaction VARCHAR(100) NULL AFTER numeroTelephone;