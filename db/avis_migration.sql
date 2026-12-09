-- =========================
-- TABLE AVIS (notes et avis des clients sur les produits)
-- =========================
-- UNIQUE (idProduit, idUtilisateur) : un client ne peut voter qu'une seule
-- fois pour un produit (la modification passe par un UPDATE).
CREATE TABLE IF NOT EXISTS avis (
    idAvis INT AUTO_INCREMENT PRIMARY KEY,
    note TINYINT NOT NULL,
    commentaire TEXT NOT NULL,
    dateAvis DATETIME DEFAULT CURRENT_TIMESTAMP,
    idProduit INT NOT NULL,
    idUtilisateur INT NOT NULL,
    FOREIGN KEY (idProduit) REFERENCES produit(idProduit)
        ON DELETE CASCADE,
    FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur)
        ON DELETE CASCADE,
    CONSTRAINT UC_avis UNIQUE (idProduit, idUtilisateur),
    CONSTRAINT CK_avis_note CHECK (note BETWEEN 1 AND 5)
);