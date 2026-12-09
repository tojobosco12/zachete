-- =========================
-- MIGRATION : BLOC LIVRAISON (page paiement)
-- Ajoute à la table commande :
--   - dateLivraisonSouhaitee : date de livraison souhaitée par le client
--   - creneauLivraison       : créneau horaire choisi (08h00-12h00 / 12h00-16h00 / 16h00-20h00)
--   - telephoneContact       : numéro de téléphone à contacter pour la livraison
-- =========================

ALTER TABLE commande
    ADD COLUMN dateLivraisonSouhaitee DATE NULL AFTER coordonneesLivraison,
    ADD COLUMN creneauLivraison VARCHAR(20) NULL AFTER dateLivraisonSouhaitee,
    ADD COLUMN telephoneContact VARCHAR(20) NULL AFTER creneauLivraison;