-- =========================================
-- MIGRATION : table paiement - étape de confirmation
-- Ajoute le statut de vérification du paiement et le numéro du destinataire.
-- Import : mysql -uroot --default-character-set=utf8mb4 bosco < db/paiement_confirmation_migration.sql
-- =========================================

ALTER TABLE paiement
    ADD COLUMN statut ENUM('EN_ATTENTE_VERIFICATION','VERIFIE','PAYE','ECHOUE') NOT NULL DEFAULT 'EN_ATTENTE_VERIFICATION' AFTER referenceTransaction,
    ADD COLUMN numeroDestinataire VARCHAR(20) NULL AFTER numeroTelephone;