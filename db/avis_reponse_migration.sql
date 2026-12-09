-- =========================================
-- MIGRATION : RÉPONSE VENDEUR SUR AVIS
-- =========================================
-- Ajoute la possibilité pour le vendeur de répondre aux avis clients
-- (modifiable, dateReponse mise à jour à chaque changement).
-- =========================================

ALTER TABLE avis
    ADD COLUMN reponse_vendeur TEXT NULL AFTER commentaire,
    ADD COLUMN dateReponse DATETIME NULL AFTER reponse_vendeur;