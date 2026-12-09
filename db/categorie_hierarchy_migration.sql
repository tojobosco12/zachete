-- Ajoute la hiérarchie aux bases créées avec l'ancien script.sql.
-- À exécuter une seule fois sur la base bosco.
ALTER TABLE categorie
    ADD COLUMN description TEXT AFTER libelle,
    ADD COLUMN urlPhoto VARCHAR(255) AFTER description,
    ADD COLUMN idCategorieParent INT NULL AFTER urlPhoto,
    ADD COLUMN actif BOOLEAN DEFAULT TRUE AFTER idCategorieParent;

ALTER TABLE categorie
    ADD CONSTRAINT fk_categorie_parent
    FOREIGN KEY (idCategorieParent) REFERENCES categorie(idCategorie)
    ON DELETE SET NULL;