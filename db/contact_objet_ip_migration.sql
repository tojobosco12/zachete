-- =========================
-- PAGE CONTACT : colonnes objet + ip (anti-spam et sujet du message)
-- =========================
ALTER TABLE contact
    ADD COLUMN objet VARCHAR(100) NULL AFTER email,
    ADD COLUMN ip VARCHAR(45) NULL AFTER message;