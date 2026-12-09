DROP DATABASE IF EXISTS bosco;
CREATE DATABASE IF NOT EXISTS bosco;
USE bosco;

-- =========================
-- TABLE ROLE UTILISATEUR
-- =========================
CREATE TABLE IF NOT EXISTS roleUtilisateur(
    idRole INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
);

-- =========================
-- TABLE PRODUIT
-- =========================
CREATE TABLE IF NOT EXISTS produit(
    idProduit INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    description TEXT,
    urlPhoto VARCHAR(255),
    prix DECIMAL(15,2) NOT NULL,
    stock INT DEFAULT 0,
    dateCreation DATETIME DEFAULT CURRENT_TIMESTAMP,
    idVendeur INT NULL,
    actif TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY(idVendeur) REFERENCES utilisateur(idUtilisateur)
        ON DELETE SET NULL
);

-- =========================
-- TABLE CATEGORIE
-- =========================
CREATE TABLE IF NOT EXISTS categorie(
    idCategorie INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(100) NOT NULL,
    description TEXT,
    urlPhoto VARCHAR(255),
    idCategorieParent INT NULL,
    actif BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (idCategorieParent) REFERENCES categorie(idCategorie)
        ON DELETE SET NULL
);

-- =========================
-- TABLE UTILISATEUR
-- =========================
CREATE TABLE IF NOT EXISTS utilisateur(
    idUtilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    telephone VARCHAR(20) NULL,
    boutiqueNom VARCHAR(100) NULL,
    boutiqueDescription TEXT NULL,
    typeProduits VARCHAR(100) NULL,
    boutiqueAdresse VARCHAR(255) NULL,
    boutiqueLatitude DECIMAL(10,7) NULL,
    boutiqueLongitude DECIMAL(10,7) NULL,
    boutiqueLogo VARCHAR(255) NULL,
    statutVendeur ENUM('EN_ATTENTE','ACTIF','SUSPENDU','REFUSE') NULL,
    motifRefus VARCHAR(255) NULL,
    cinRecto VARCHAR(255) NULL,
    cinVerso VARCHAR(255) NULL,
    motDePasse VARCHAR(255) NOT NULL,
    urlPhoto VARCHAR(255),
    Genre VARCHAR (10),
    actif BOOLEAN DEFAULT TRUE,
    dateCreation DATETIME DEFAULT CURRENT_TIMESTAMP,
    idRole INT,
    FOREIGN KEY(idRole) REFERENCES roleUtilisateur(idRole)
        ON DELETE RESTRICT
);

-- =========================
-- TABLE PANIER
-- =========================
CREATE TABLE IF NOT EXISTS panier(
    idUtilisateur INT NOT NULL,
    idProduit INT NOT NULL,
    quantite INT NOT NULL DEFAULT 1,
    PRIMARY KEY (idUtilisateur, idProduit),
    FOREIGN KEY(idUtilisateur) REFERENCES utilisateur(idUtilisateur)
        ON DELETE CASCADE,
    FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
        ON DELETE CASCADE,
    CONSTRAINT CK_panier_quantite CHECK (quantite > 0)
);

-- =========================
-- TABLE MOUVEMENT STOCK
-- =========================
CREATE TABLE IF NOT EXISTS mouvementStock(
    idMouvementStock INT AUTO_INCREMENT PRIMARY KEY,
    quantite INT NOT NULL,
    dateMouvement DATETIME DEFAULT CURRENT_TIMESTAMP,
    typeMouvement ENUM('ENTREE','SORTIE') NOT NULL,
    idProduit INT NOT NULL,
    FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
        ON DELETE CASCADE
);

-- =========================
-- TABLE CATEGORIE PRODUIT
-- =========================
CREATE TABLE IF NOT EXISTS categorieProduit(
    idCategorieProduit INT AUTO_INCREMENT PRIMARY KEY,
    idCategorie INT NOT NULL,
    idProduit INT NOT NULL,
    FOREIGN KEY(idCategorie) REFERENCES categorie(idCategorie)
        ON DELETE CASCADE,
    FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
        ON DELETE CASCADE,
        CONSTRAINT UC_CategorieProduit UNIQUE (idCategorie, idProduit)
);

-- =========================
-- TABLE COMMANDE
-- =========================
CREATE TABLE IF NOT EXISTS commande(
    idCommande INT AUTO_INCREMENT PRIMARY KEY,
    total DECIMAL(15,2) DEFAULT 0,
    dateCommande DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('EN_ATTENTE','PAYEE','LIVREE','ANNULEE') DEFAULT 'EN_ATTENTE',
    lieuLivraison TEXT NULL,
    coordonneesLivraison VARCHAR(60) NULL,
    dateLivraisonSouhaitee DATE NULL,
    creneauLivraison VARCHAR(20) NULL,
    telephoneContact VARCHAR(20) NULL,
    statutLivraison ENUM('EN_ATTENTE','LIVRAISON_EN_COURS','LIVREE') NOT NULL DEFAULT 'EN_ATTENTE',
    idUtilisateur INT NOT NULL,
    FOREIGN KEY(idUtilisateur) REFERENCES utilisateur(idUtilisateur)
        ON DELETE CASCADE
);

-- =========================
-- TABLE DETAIL COMMANDE
-- =========================
CREATE TABLE IF NOT EXISTS detailCommande(
    idDetailCommande INT AUTO_INCREMENT PRIMARY KEY,
    quantite INT NOT NULL,
    prixUnitaire DECIMAL(15,2) NOT NULL,
    idProduit INT NOT NULL,
    idCommande INT NOT NULL,
    FOREIGN KEY(idProduit) REFERENCES produit(idProduit)
        ON DELETE CASCADE,
    FOREIGN KEY(idCommande) REFERENCES commande(idCommande)
        ON DELETE CASCADE
);

-- =========================
-- TABLE PAIEMENT
-- =========================
CREATE TABLE IF NOT EXISTS paiement(
    idPaiement INT AUTO_INCREMENT PRIMARY KEY,
    montantPaye DECIMAL(15,2) NOT NULL,
    datePaiement DATETIME DEFAULT CURRENT_TIMESTAMP,
    modePaiement ENUM('CARTE','MOBILE_MONEY','VIREMENT','ESPECES','MVOLA','AIRTEL_MONEY','ORANGE_MONEY') NOT NULL,
    numeroTelephone VARCHAR(20) NULL,
    numeroDestinataire VARCHAR(20) NULL,
    referenceTransaction VARCHAR(100) NULL,
    statut ENUM('EN_ATTENTE_VERIFICATION','VERIFIE','PAYE','ECHOUE') NOT NULL DEFAULT 'EN_ATTENTE_VERIFICATION',
    idCommande INT NOT NULL,
    FOREIGN KEY(idCommande) REFERENCES commande(idCommande)
        ON DELETE CASCADE
);


-- Insert default roles
INSERT INTO roleUtilisateur (libelle) VALUES ('client') ON DUPLICATE KEY UPDATE libelle=libelle;
INSERT INTO roleUtilisateur (libelle) VALUES ('vendeur') ON DUPLICATE KEY UPDATE libelle=libelle;
INSERT INTO roleUtilisateur (libelle) VALUES ('admin') ON DUPLICATE KEY UPDATE libelle=libelle;

/* ANDRANA FOTSINY*/
-- =========================
-- INSERTIONS DE DONNÉES DE TEST
-- =========================

-- 1. Rôles
INSERT INTO roleUtilisateur (libelle) VALUES ('client'), ('admin'), ('vendeur');

-- 2. Utilisateurs de test (Mots de passe hachés pour PHP : "password123")
INSERT INTO utilisateur (nom, email, motDePasse, Genre, idRole) VALUES
('Jean Dupont', 'client@test.com', '$bosco12.', 'Masculin', 1),
('Admin Bosco', 'admin@bosco.com', '$bosco12.', 'Masculin', 2);

-- 5. Liaison Categorie / Produit
INSERT INTO categorieProduit (idCategorie, idProduit) VALUES (1, 1), (3, 2);

--======================
--CONTACT
--=====================
CREATE TABLE IF NOT EXISTS contact (
    idContact INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    objet VARCHAR(100) NULL,
    message TEXT NOT NULL,
    ip VARCHAR(45) NULL,
    dateEnvoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    idUtilisateur INT,
    FOREIGN KEY (idUtilisateur) REFERENCES utilisateur(idUtilisateur) ON DELETE SET NULL
);

-- =========================
-- TABLE AVIS (notes et avis des clients sur les produits)
-- =========================
CREATE TABLE IF NOT EXISTS avis (
    idAvis INT AUTO_INCREMENT PRIMARY KEY,
    note TINYINT NOT NULL,
    commentaire TEXT NOT NULL,
    reponse_vendeur TEXT NULL,
    dateReponse DATETIME NULL,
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