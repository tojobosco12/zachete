-- =========================================
-- MIGRATION : DEMANDES DE COMPTE VENDEUR
-- =========================================
-- Le client reste rôle "client" tant que l'admin n'a pas accepté.
-- statutVendeur est utilisé comme état de la demande :
--   EN_ATTENTE = demande en cours  /  ACTIF  = validé
--   SUSPENDU   = suspendu          /  REFUSE = refusé (motifRefus renseigné)
-- Idempotente si chaque ALTER est appliqué une seule fois.

-- 1. Étendre l'ENUM statutVendeur avec REFUSE
ALTER TABLE utilisateur
    MODIFY statutVendeur ENUM('EN_ATTENTE','ACTIF','SUSPENDU','REFUSE') NULL;

-- 2. Informations de la demande / de la boutique
ALTER TABLE utilisateur
    ADD COLUMN typeProduits VARCHAR(100) NULL AFTER boutiqueDescription,
    ADD COLUMN motifRefus VARCHAR(255) NULL AFTER statutVendeur;

-- 3. Documents sensibles (CIN) : stockés dans /cin (hors accès public)
ALTER TABLE utilisateur
    ADD COLUMN cinRecto VARCHAR(255) NULL AFTER motifRefus,
    ADD COLUMN cinVerso VARCHAR(255) NULL AFTER cinRecto;

-- 4. Coordonnées GPS de la boutique
ALTER TABLE utilisateur
    ADD COLUMN boutiqueLatitude DECIMAL(10,7) NULL AFTER boutiqueAdresse,
    ADD COLUMN boutiqueLongitude DECIMAL(10,7) NULL AFTER boutiqueLatitude;