<?php
require_once __DIR__ . '/connexion.php';

define('FONCTION_VERSION', '20241219_01');

function set_flash_and_redirect($message, $location) {
    $_SESSION['flash'] = $message;
    header("Location: $location");
    exit();
}

function flash($message, $class = 'success') {
    if (!isset($_SESSION)) {
        session_start();
    }
    $_SESSION['flash'] = $message;
    $_SESSION['flash_type'] = $class;
}

function afficherFlash() {
    if (isset($_SESSION['flash'])) {
        $message = $_SESSION['flash'];
        $type = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash'], $_SESSION['flash_type']);
        $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;
        echo "<script>
            var _flashMsg = " . json_encode($message, $flags) . ";
            var _flashType = " . json_encode($type, $flags) . ";
            if (typeof window.showToast === 'function') {
                window.showToast(_flashMsg, _flashType);
            } else {
                if (!window.__flashToasts) window.__flashToasts = [];
                window.__flashToasts.push({ message: _flashMsg, type: _flashType });
            }
        </script>";
    }
}

function write_log($level, $message) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/app.log';
    $time = date('Y-m-d H:i:s');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'CLI';
    $entry = "[$time] [$level] [$ip] $message\n";
    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

function inscrireUtilisateur($nom, $email, $motDePasse, $urlPhoto, $idRole = null, $actif = 1) {
    $conn = connect();

    if ($idRole === null) {
        $query = "INSERT INTO utilisateur (nom, email, motDePasse, urlPhoto, actif) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            write_log('ERROR', "inscrireUtilisateur: prepare failed - " . mysqli_error($conn));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "ssssi", $nom, $email, $motDePasse, $urlPhoto, $actif);
    } else {
        $query = "INSERT INTO utilisateur (nom, email, motDePasse, urlPhoto, idRole, actif) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        if (!$stmt) {
            write_log('ERROR', "inscrireUtilisateur: prepare failed - " . mysqli_error($conn));
            return false;
        }
        mysqli_stmt_bind_param($stmt, "ssssii", $nom, $email, $motDePasse, $urlPhoto, $idRole, $actif);
    }

    $result = mysqli_stmt_execute($stmt);
    if ($result) {
        write_log('INFO', "inscrireUtilisateur: success email={$email}");
    } else {
        write_log('ERROR', "inscrireUtilisateur: execute failed - " . mysqli_error($conn));
    }
    mysqli_stmt_close($stmt);
    close_connection();

    return $result;
}

function connecterUtilisateur($email, $motDePasse) {
    $conn = connect();

    // Try to select idRole if present; fall back if column doesn't exist
    $query = "SELECT idUtilisateur, email, motDePasse, actif, idRole FROM utilisateur WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if ($user = mysqli_fetch_assoc($result)) {
            if ($motDePasse == $user['motDePasse'] && $user['actif']) {
                $_SESSION['user_id'] = $user['idUtilisateur'];
                if (isset($user['idRole'])) {
                    $_SESSION['role_id'] = $user['idRole'];
                }
                mysqli_free_result($result);
                write_log('INFO', "connecterUtilisateur: success email={$email}");
                close_connection();
                return true;
            }
        }
        mysqli_free_result($result);
        write_log('WARN', "connecterUtilisateur: authentication failed for email={$email}");
        close_connection();
        return false;
    }

    // Fallback: select without idRole
    $query = "SELECT idUtilisateur, email, motDePasse, actif FROM utilisateur WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) return false;
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($user = mysqli_fetch_assoc($result)) {
        if ($motDePasse == $user['motDePasse'] && $user['actif']) {
            $_SESSION['user_id'] = $user['idUtilisateur'];
            mysqli_free_result($result);
            write_log('INFO', "connecterUtilisateur (fallback): success email={$email}");
            close_connection();
            return true;
        }
    }
    mysqli_free_result($result);
    write_log('WARN', "connecterUtilisateur (fallback): authentication failed for email={$email}");
    close_connection();
    return false;
}

function ajouterProduit($libelle, $description, $urlPhoto, $prix, $stock = 0) {
    $conn = connect();
    $query = "INSERT INTO produit (libelle, description, urlPhoto, prix, stock) VALUES (?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        write_log('ERROR', "ajouterProduit: prepare failed - " . mysqli_error($conn));
        return false;
    }
    mysqli_stmt_bind_param($stmt, "sssdi", $libelle, $description, $urlPhoto, $prix, $stock);
    $res = mysqli_stmt_execute($stmt);
    if ($res) {
        write_log('INFO', "ajouterProduit: success libelle={$libelle}");
    } else {
        write_log('ERROR', "ajouterProduit: execute failed - " . mysqli_error($conn));
    }
    mysqli_stmt_close($stmt);
    close_connection();
    return $res;
}

function getProduits() {
    $conn = connect();
    $query = "SELECT * FROM produit WHERE actif = 1 ORDER BY dateCreation DESC";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        write_log('ERROR', "getProduits: prepare failed - " . mysqli_error($conn));
        return false;
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    write_log('INFO', "getProduits: fetched products ordered by price desc");
    return $result;
}

function supprimerProduit($idProduit) {
    $conn = connect();
    $query = "DELETE FROM produit WHERE idProduit = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        write_log('ERROR', "supprimerProduit: prepare failed - " . mysqli_error($conn));
        return false;
    }
    mysqli_stmt_bind_param($stmt, "i", $idProduit);
    $res = mysqli_stmt_execute($stmt);
    if ($res) {
        write_log('INFO', "supprimerProduit: deleted id={$idProduit}");
    } else {
        write_log('ERROR', "supprimerProduit: execute failed - " . mysqli_error($conn));
    }
    mysqli_stmt_close($stmt);
    close_connection();
    return $res;
}

function getRoleIdByLibelle($libelle) {
    $conn = connect();
    $query = "SELECT idRole FROM roleUtilisateur WHERE libelle = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        write_log('ERROR', "getRoleIdByLibelle: prepare failed - " . mysqli_error($conn));
        return null;
    }
    mysqli_stmt_bind_param($stmt, "s", $libelle);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        $id = (int)$row['idRole'];
        mysqli_free_result($result);
        write_log('INFO', "getRoleIdByLibelle: found id={$id} for libelle={$libelle}");
        return $id;
    }
    mysqli_free_result($result);
    write_log('WARN', "getRoleIdByLibelle: no role found for libelle={$libelle}");
    return null;
}

function getProduitById($idProduit) {
    $conn = connect();
    $query = "SELECT * FROM produit WHERE idProduit = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        write_log('ERROR', "getProduitById: prepare failed - " . mysqli_error($conn));
        return null;
    }
    mysqli_stmt_bind_param($stmt, "i", $idProduit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($result)) {
        mysqli_free_result($result);
        close_connection();
        return $row;
    }
    mysqli_free_result($result);
    close_connection();
    return null;
}

function getCategoriesForProduct($con, $idProduit, $max = 0) {
    $idProduit = (int) $idProduit;
    $sql = "SELECT c.libelle FROM categorie c
            INNER JOIN categorieProduit cp ON cp.idCategorie = c.idCategorie
            WHERE cp.idProduit = $idProduit";
    $res = mysqli_query($con, $sql);
    $categories = [];
    if ($res) {
        while ($cat = mysqli_fetch_assoc($res)) {
            $categories[] = $cat['libelle'];
        }
    }
    if ($max > 0) {
        $categories = array_slice($categories, 0, $max);
    }
    return $categories;
}

function getAllCategories($con = null) {
    if ($con === null) {
        $con = connect();
    }
    $res = mysqli_query($con, "SELECT DISTINCT c.idCategorie, c.libelle
                               FROM categorie c
                               INNER JOIN categorieProduit cp ON cp.idCategorie = c.idCategorie
                               ORDER BY c.libelle");
    $categories = [];
    if ($res) {
        while ($cat = mysqli_fetch_assoc($res)) {
            $categories[] = $cat;
        }
    }
    return $categories;
}

function getCategorieDescendants($con = null, $idCategorie = null) {
    if ($con === null) {
        $con = connect();
    }
    $idCategorie = (int) $idCategorie;
    if ($idCategorie <= 0) {
        return [];
    }
    $ids = [$idCategorie];
    $enfants = getSousCategories($con, $idCategorie);
    foreach ($enfants as $enfant) {
        $ids = array_merge($ids, getCategorieDescendants($con, (int) $enfant['idCategorie']));
    }
    return $ids;
}

function getCategoriesArborescence($con = null) {
    if ($con === null) {
        $con = connect();
    }
    $principales = getCategoriesPrincipales($con);
    foreach ($principales as &$categorie) {
        $categorie['sous_categories'] = getSousCategories($con, (int) $categorie['idCategorie']);
    }
    unset($categorie);
    return $principales;
}

function getProduitsParCategories($con, array $categoriesIds) {
    $ids = array_filter(array_map('intval', $categoriesIds), fn($v) => $v > 0);
    if (empty($ids)) {
        return getProduits();
    }
    // On élargit chaque catégorie sélectionnée à ses sous-catégories
    $tousIds = [];
    foreach ($ids as $idCat) {
        $tousIds = array_merge($tousIds, getCategorieDescendants($con, $idCat));
    }
    $tousIds = array_values(array_unique(array_filter($tousIds, fn($v) => $v > 0)));
    if (empty($tousIds)) {
        return getProduits();
    }
    $in = implode(',', $tousIds);
    $sql = "SELECT DISTINCT p.* FROM produit p
            INNER JOIN categorieProduit cp ON cp.idProduit = p.idProduit
            WHERE cp.idCategorie IN ($in) AND p.actif = 1
            ORDER BY p.dateCreation DESC";
    return mysqli_query($con, $sql);
}

function getCartCount($con, $idUtilisateur) {
    $idUtilisateur = (int) $idUtilisateur;
    $sql = "SELECT SUM(quantite) as total FROM panier WHERE idUtilisateur = $idUtilisateur";
    $res = mysqli_query($con, $sql);
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        return (int) ($row['total'] ?? 0);
    }
    return 0;
}

function getCartCountForCurrentUser($con = null) {
    if (!isset($_SESSION["id_utilisateur"])) {
        return 0;
    }
    if ($con === null) {
        $con = connect();
    }
    return getCartCount($con, $_SESSION["id_utilisateur"]);
}

function modifierProduit($idProduit, $libelle, $description, $urlPhoto, $prix, $stock) {
    $conn = connect();
    $query = "UPDATE produit SET libelle = ?, description = ?, urlPhoto = ?, prix = ?, stock = ? WHERE idProduit = ?";
    $stmt = mysqli_prepare($conn, $query);
    if (!$stmt) {
        write_log('ERROR', "modifierProduit: prepare failed - " . mysqli_error($conn));
        return false;
    }
    mysqli_stmt_bind_param($stmt, "sssdii", $libelle, $description, $urlPhoto, $prix, $stock, $idProduit);
    $result = mysqli_stmt_execute($stmt);
    if ($result) {
        write_log('INFO', "modifierProduit: updated id={$idProduit}");
    } else {
        write_log('ERROR', "modifierProduit: execute failed - " . mysqli_error($conn));
    }
    mysqli_stmt_close($stmt);
    close_connection();
    return $result;
}

function getCategoriesPrincipales($con = null) {
    if ($con === null) {
        $con = connect();
    }
    $sql = "SELECT c.* FROM categorie c
            WHERE c.idCategorieParent IS NULL
            ORDER BY c.libelle";
    $res = mysqli_query($con, $sql);
    $categories = [];
    if ($res) {
        while ($cat = mysqli_fetch_assoc($res)) {
            $categories[] = $cat;
        }
    }
    return $categories;
}

function getSousCategories($con = null, $idCategorie = null) {
    if ($con === null) {
        $con = connect();
    }
    $idCategorie = (int) $idCategorie;
    if ($idCategorie <= 0) {
        return [];
    }
    $sql = "SELECT c.* FROM categorie c
            WHERE c.idCategorieParent = $idCategorie
            ORDER BY c.libelle";
    $res = mysqli_query($con, $sql);
    $categories = [];
    if ($res) {
        while ($cat = mysqli_fetch_assoc($res)) {
            $categories[] = $cat;
        }
    }
    return $categories;
}

function compterProduitsCategorie($con = null, $idCategorie = null) {
    if ($con === null) {
        $con = connect();
    }
    $idCategorie = (int) $idCategorie;
    if ($idCategorie <= 0) {
        return 0;
    }
    $sql = "SELECT COUNT(*) AS nb FROM categorieProduit
            WHERE idCategorie = $idCategorie";
    $res = mysqli_query($con, $sql);
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        return (int) ($row['nb'] ?? 0);
    }
    return 0;
}

// =========================================
// PAIEMENT : helpers
// =========================================

// Calcule le total courant du panier d'un utilisateur (base de données)
function getTotalPanier($con = null, $idUser = null) {
    if ($con === null) {
        $con = connect();
    }
    $idUser = (int) $idUser;
    if ($idUser <= 0) {
        return 0.0;
    }
    $sql = "SELECT COALESCE(SUM(p.prix * pa.quantite), 0) AS total
            FROM panier pa
            JOIN produit p ON pa.idProduit = p.idProduit
            WHERE pa.idUtilisateur = $idUser";
    $res = mysqli_query($con, $sql);
    if ($res) {
        $row = mysqli_fetch_assoc($res);
        return (float) ($row['total'] ?? 0);
    }
    return 0.0;
}

// Normalise un numéro malgache en format national (10 chiffres, sans +261).
// Retourne la chaîne normalisée, ou null si le numéro est vide.
function normaliserTelephoneMalagasy($numero) {
    $num = trim((string) $numero);
    if ($num === '') {
        return null;
    }
    // Retirer espaces, tirets, points
    $num = preg_replace('/[\s\-.]+/', '', $num);

    // Gérer les préfixes internationaux
    if (strpos($num, '+261') === 0) {
        $num = '0' . substr($num, 4); // +261 34... -> 034...
    } elseif (strpos($num, '00261') === 0) {
        $num = '0' . substr($num, 5); // 00261 34... -> 034...
    }
    return $num;
}

// Valide un numéro de téléphone au format malgache (format général).
// Accepte : 034 12 345 67, 0341234567, +261 34 12 345 67, 00261 34 12 345 67
// Retourne true si valide, false sinon.
function validerTelephoneMalagasy($numero) {
    $num = normaliserTelephoneMalagasy($numero);
    return is_string($num) && (bool) preg_match('/^03[2-9]\d{7}$/', $num);
}

// Préfixes (3 premiers chiffres) autorisés par opérateur Mobile Money.
function prefixesParOperateur() {
    return [
        'MVOLA'         => ['034', '038'],
        'AIRTEL_MONEY'  => ['033'],
        'ORANGE_MONEY'  => ['032', '037'],
    ];
}

// Vérifie que le numéro, en plus du format malgache, correspond aux préfixes
// de l'opérateur choisi (Mvola 034/038, Airtel 033, Orange 032/037).
function validerTelephonePourOperateur($numero, $operateur) {
    if (!validerTelephoneMalagasy($numero)) {
        return false;
    }
    $prefixes = prefixesParOperateur();
    if (!isset($prefixes[$operateur])) {
        return false;
    }
    $num = normaliserTelephoneMalagasy($numero);
    $prefix = substr($num, 0, 3);
    return in_array($prefix, $prefixes[$operateur], true);
}

// =========================================
// RÔLES & AUTHENTIFICATION (CLIENT / VENDEUR / ADMIN)
// =========================================

// Id du rôle "vendeur" (mis en cache pour éviter des requêtes répétées)
function obtenirIdRoleVendeur() {
    static $id = null;
    if ($id === null) {
        $id = getRoleIdByLibelle('vendeur');
    }
    return $id;
}

function obtenirIdRoleAdmin() {
    static $id = null;
    if ($id === null) {
        $id = getRoleIdByLibelle('admin');
    }
    return $id;
}

function estAdmin() {
    return isset($_SESSION['id_role']) && (int) $_SESSION['id_role'] === (int) obtenirIdRoleAdmin();
}

// Rôle vendeur connecté (indépendamment du statut de validation)
function estVendeurConnecte() {
    return isset($_SESSION['id_role'], $_SESSION['id_utilisateur'])
        && (int) $_SESSION['id_role'] === (int) obtenirIdRoleVendeur();
}

// Rôle vendeur ET compte validé (ACTIF)
function estVendeur($con = null) {
    if (!estVendeurConnecte()) {
        return false;
    }
    $statut = getStatutVendeur($con, (int) $_SESSION['id_utilisateur']);
    return $statut === 'ACTIF';
}

function estClient() {
    return isset($_SESSION['id_role']) && (int) $_SESSION['id_role'] === (int) getRoleIdByLibelle('client');
}

// Statut du compte vendeur d'un utilisateur (ou null s'il n'est pas vendeur)
function getStatutVendeur($con, $idUtilisateur) {
    if ($con === null) {
        $con = connect();
    }
    $idUtilisateur = (int) $idUtilisateur;
    if ($idUtilisateur <= 0) {
        return null;
    }
    $res = mysqli_query($con, "SELECT statutVendeur FROM utilisateur WHERE idUtilisateur = $idUtilisateur");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return $row['statutVendeur'];
    }
    return null;
}

// =========================================
// VENDEUR : PRODUITS, STATS, COMMANDES
// =========================================

// Vérifie qu'un produit appartient bien au vendeur donné.
function produitAppartientAVendeur($con, $idProduit, $idVendeur) {
    $idProduit = (int) $idProduit;
    $idVendeur = (int) $idVendeur;
    $res = mysqli_query($con, "SELECT COUNT(*) AS nb FROM produit WHERE idProduit = $idProduit AND idVendeur = $idVendeur");
    if ($res && $row = mysqli_fetch_assoc($res)) {
        return (int) $row['nb'] > 0;
    }
    return false;
}

// Liste des produits d'un vendeur (avec recherche optionnelle)
function getProduitsVendeur($con, $idVendeur, $recherche = '') {
    $idVendeur = (int) $idVendeur;
    $sql = "SELECT * FROM produit WHERE idVendeur = $idVendeur";
    if ($recherche !== '') {
        $rechercheEsc = mysqli_real_escape_string($con, $recherche);
        $sql .= " AND (libelle LIKE '%$rechercheEsc%' OR description LIKE '%$rechercheEsc%')";
    }
    $sql .= " ORDER BY dateCreation DESC";
    return mysqli_query($con, $sql);
}

// Statistiques globales d'un vendeur
function getStatsVendeur($con, $idVendeur) {
    $idVendeur = (int) $idVendeur;
    $stats = [
        'produits'         => 0,
        'produits_actifs'  => 0,
        'stock_faible'     => 0,
        'commandes'        => 0,
        'ventes'           => 0.0,
        'ventes_count'     => 0,
    ];
    $q = function ($sql) use ($con) {
        $res = mysqli_query($con, $sql);
        if ($res && $row = mysqli_fetch_assoc($res)) {
            return $row;
        }
        return null;
    };
    $row = $q("SELECT COUNT(*) AS nb FROM produit WHERE idVendeur = $idVendeur");
    $stats['produits'] = (int) ($row['nb'] ?? 0);
    $row = $q("SELECT COUNT(*) AS nb FROM produit WHERE idVendeur = $idVendeur AND actif = 1");
    $stats['produits_actifs'] = (int) ($row['nb'] ?? 0);
    $row = $q("SELECT COUNT(*) AS nb FROM produit WHERE idVendeur = $idVendeur AND stock <= 5");
    $stats['stock_faible'] = (int) ($row['nb'] ?? 0);
    $row = $q("SELECT COUNT(DISTINCT dc.idCommande) AS nb
               FROM detailCommande dc
               INNER JOIN produit p ON p.idProduit = dc.idProduit
               WHERE p.idVendeur = $idVendeur");
    $stats['commandes'] = (int) ($row['nb'] ?? 0);
    $row = $q("SELECT COALESCE(SUM(dc.quantite * dc.prixUnitaire), 0) AS total,
                      COUNT(dc.idDetailCommande) AS nb
               FROM detailCommande dc
               INNER JOIN produit p ON p.idProduit = dc.idProduit
               WHERE p.idVendeur = $idVendeur");
    $stats['ventes'] = (float) ($row['total'] ?? 0);
    $stats['ventes_count'] = (int) ($row['nb'] ?? 0);
    return $stats;
}

// Commandes contenant au moins un produit du vendeur.
// Chaque commande contient uniquement les lignes du vendeur + un total partiel.
function getCommandesVendeur($con, $idVendeur) {
    $idVendeur = (int) $idVendeur;
    $sql = "SELECT c.idCommande, c.dateCommande, c.statut, c.statutLivraison,
                   c.lieuLivraison, c.dateLivraisonSouhaitee, c.creneauLivraison,
                   c.telephoneContact, c.coordonneesLivraison,
                   u.nom AS nom_client,
                   SUM(dc.quantite * dc.prixUnitaire) AS total_vendeur
            FROM detailCommande dc
            INNER JOIN produit p ON p.idProduit = dc.idProduit
            INNER JOIN commande c ON c.idCommande = dc.idCommande
            INNER JOIN utilisateur u ON u.idUtilisateur = c.idUtilisateur
            WHERE p.idVendeur = $idVendeur
            GROUP BY c.idCommande
            ORDER BY c.dateCommande DESC";
    $res = mysqli_query($con, $sql);
    $commandes = [];
    if ($res) {
        while ($cmd = mysqli_fetch_assoc($res)) {
            // Lignes du vendeur pour cette commande
            $sqlLignes = "SELECT dc.idDetailCommande, dc.quantite, dc.prixUnitaire,
                                 p.idProduit, p.libelle, p.urlPhoto
                          FROM detailCommande dc
                          INNER JOIN produit p ON p.idProduit = dc.idProduit
                          WHERE dc.idCommande = " . (int) $cmd['idCommande'] . "
                            AND p.idVendeur = $idVendeur";
            $resLignes = mysqli_query($con, $sqlLignes);
            $cmd['lignes'] = [];
            if ($resLignes) {
                while ($ligne = mysqli_fetch_assoc($resLignes)) {
                    $cmd['lignes'][] = $ligne;
                }
            }
            $commandes[] = $cmd;
        }
    }
    return $commandes;
}

// Ventes par produit pour le graphique des statistiques vendeur
function getVentesParProduitVendeur($con, $idVendeur, $limite = 8) {
    $idVendeur = (int) $idVendeur;
    $limite = (int) $limite;
    $sql = "SELECT p.libelle, SUM(dc.quantite) AS qte, SUM(dc.quantite * dc.prixUnitaire) AS ca
            FROM detailCommande dc
            INNER JOIN produit p ON p.idProduit = dc.idProduit
            WHERE p.idVendeur = $idVendeur
            GROUP BY p.idProduit
            ORDER BY ca DESC
            LIMIT $limite";
    $res = mysqli_query($con, $sql);
    $rows = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

// =========================================
// DEMANDE DE COMPTE VENDEUR
// =========================================

// Liste blanche des types de produits vendus (formulaire "Devenir vendeur")
function getListeTypesProduits() {
    return ['Électronique', 'Vêtements', 'Alimentation', 'Cosmétiques', 'Maison', 'Autre'];
}

// Vérifie qu'un "type de produits" fait partie de la liste blanche.
function validerTypeProduits($type) {
    return in_array($type, getListeTypesProduits(), true);
}

// Vérifie des coordonnées GPS "lat, lng" (format du paiement) ou "lat, lng".
// Retourne false si invalide, sinon un tableau ['lat' => float, 'lng' => float].
function validerCoordonnees($coordonnees) {
    $coordonnees = trim($coordonnees);
    if ($coordonnees === '') {
        return false;
    }
    if (mb_strlen($coordonnees) > 60) {
        return false;
    }
    if (!preg_match('/^(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)$/', $coordonnees, $m)) {
        return false;
    }
    $lat = (float) $m[1];
    $lng = (float) $m[2];
    if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
        return false;
    }
    return ['lat' => $lat, 'lng' => $lng];
}

// Upload sécurisé d'un document sensible (CIN) vers le dossier /cin.
// Retourne le chemin relatif ("cin/xxx.jpg") ou false/null.
function uploaderDocumentSensible($fichier, $idUtilisateur, $prefixe) {
    if (empty($fichier['name']) || !empty($fichier['error'])) {
        return null;
    }
    $maxSize = 2 * 1024 * 1024; // 2 Mo
    if ($fichier['size'] > $maxSize) {
        return false;
    }
    // Vrai type MIME détecté par le contenu (jamais l'extension)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $fichier['tmp_name']);
    finfo_close($finfo);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedMimes[$mime])) {
        return false;
    }
    $ext = $allowedMimes[$mime];

    $dossierCin = dirname(__DIR__) . '/cin';
    if (!is_dir($dossierCin)) {
        mkdir($dossierCin, 0777, true);
    }
    // Nom sécurisé côté serveur, sans aucune donnée fournie par l'utilisateur
    $nomFichier = $prefixe . '_' . (int) $idUtilisateur . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    if (!move_uploaded_file($fichier['tmp_name'], $dossierCin . '/' . $nomFichier)) {
        return false;
    }
    return 'cin/' . $nomFichier;
}

// =========================================
// AVIS & NOTES VENDEUR
// =========================================

// Statistiques globales des avis d'un vendeur
// Retourne : moyenne_globale, total_avis, repartition[1..5],
// meilleurs_produits (top 5), moins_bien_notes (bottom 5)
function getStatsAvisVendeur($con, $idVendeur) {
    $idVendeur = (int) $idVendeur;
    $stats = [
        'moyenne_globale' => 0.0,
        'total_avis' => 0,
        'repartition' => [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0],
        'meilleurs_produits' => [],
        'moins_bien_notes' => [],
    ];

    // Note moyenne globale + total avis + répartition
    $sql = "SELECT AVG(a.note) AS moy, COUNT(*) AS total,
                   SUM(CASE WHEN a.note = 1 THEN 1 ELSE 0 END) AS n1,
                   SUM(CASE WHEN a.note = 2 THEN 1 ELSE 0 END) AS n2,
                   SUM(CASE WHEN a.note = 3 THEN 1 ELSE 0 END) AS n3,
                   SUM(CASE WHEN a.note = 4 THEN 1 ELSE 0 END) AS n4,
                   SUM(CASE WHEN a.note = 5 THEN 1 ELSE 0 END) AS n5
            FROM avis a
            INNER JOIN produit p ON p.idProduit = a.idProduit
            WHERE p.idVendeur = $idVendeur";
    $res = mysqli_query($con, $sql);
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $stats['moyenne_globale'] = $row['moy'] ? round((float) $row['moy'], 2) : 0.0;
        $stats['total_avis'] = (int) $row['total'];
        $stats['repartition'][1] = (int) $row['n1'];
        $stats['repartition'][2] = (int) $row['n2'];
        $stats['repartition'][3] = (int) $row['n3'];
        $stats['repartition'][4] = (int) $row['n4'];
        $stats['repartition'][5] = (int) $row['n5'];
    }

    // Top 5 produits les mieux notés (min 1 avis, ordre note desc puis nb avis desc)
    $sql = "SELECT p.idProduit, p.libelle, AVG(a.note) AS moy, COUNT(*) AS nb
            FROM avis a
            INNER JOIN produit p ON p.idProduit = a.idProduit
            WHERE p.idVendeur = $idVendeur
            GROUP BY p.idProduit
            HAVING COUNT(*) >= 1
            ORDER BY moy DESC, nb DESC
            LIMIT 5";
    $res = mysqli_query($con, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $stats['meilleurs_produits'][] = [
                'idProduit' => (int) $row['idProduit'],
                'libelle' => $row['libelle'],
                'moyenne' => round((float) $row['moy'], 2),
                'nb_avis' => (int) $row['nb'],
            ];
        }
    }

    // Bottom 5 produits les moins bien notés
    $sql = "SELECT p.idProduit, p.libelle, AVG(a.note) AS moy, COUNT(*) AS nb
            FROM avis a
            INNER JOIN produit p ON p.idProduit = a.idProduit
            WHERE p.idVendeur = $idVendeur
            GROUP BY p.idProduit
            HAVING COUNT(*) >= 1
            ORDER BY moy ASC, nb ASC
            LIMIT 5";
    $res = mysqli_query($con, $sql);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $stats['moins_bien_notes'][] = [
                'idProduit' => (int) $row['idProduit'],
                'libelle' => $row['libelle'],
                'moyenne' => round((float) $row['moy'], 2),
                'nb_avis' => (int) $row['nb'],
            ];
        }
    }

    return $stats;
}

// Liste paginée des avis d'un vendeur
// Retourne un tableau [ 'data' => [...], 'total' => int, 'pages' => int ]
function getAvisVendeur($con, $idVendeur, $page = 1, $parPage = 20) {
    $idVendeur = (int) $idVendeur;
    $page = max(1, (int) $page);
    $parPage = max(1, min(100, (int) $parPage));
    $offset = ($page - 1) * $parPage;

    // Total
    $sqlTotal = "SELECT COUNT(*) AS total
                 FROM avis a
                 INNER JOIN produit p ON p.idProduit = a.idProduit
                 WHERE p.idVendeur = $idVendeur";
    $res = mysqli_query($con, $sqlTotal);
    $total = 0;
    if ($res && $row = mysqli_fetch_assoc($res)) {
        $total = (int) $row['total'];
    }
    $pages = $total > 0 ? (int) ceil($total / $parPage) : 1;

    // Données
    $sql = "SELECT a.idAvis, a.note, a.commentaire, a.dateAvis, a.reponse_vendeur, a.dateReponse,
                   p.idProduit, p.libelle AS produit_libelle,
                   u.nom AS client_nom
            FROM avis a
            INNER JOIN produit p ON p.idProduit = a.idProduit
            INNER JOIN utilisateur u ON u.idUtilisateur = a.idUtilisateur
            WHERE p.idVendeur = $idVendeur
            ORDER BY a.dateAvis DESC
            LIMIT $parPage OFFSET $offset";
    $res = mysqli_query($con, $sql);
    $data = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $data[] = $row;
        }
    }

    return ['data' => $data, 'total' => $total, 'pages' => $pages, 'page' => $page];
}

// Réponse du vendeur à un avis (création ou modification)
// Vérifie que le produit appartient bien au vendeur
// Retourne true si OK, false sinon
function repondreAvis($con, $idAvis, $reponse, $idVendeur) {
    $idAvis = (int) $idAvis;
    $idVendeur = (int) $idVendeur;
    $reponse = trim($reponse);
    if ($reponse === '') {
        return false;
    }

    // Vérifier que l'avis concerne un produit du vendeur
    $sql = "SELECT a.idAvis FROM avis a
            INNER JOIN produit p ON p.idProduit = a.idProduit
            WHERE a.idAvis = $idAvis AND p.idVendeur = $idVendeur";
    $res = mysqli_query($con, $sql);
    if (!$res || mysqli_num_rows($res) === 0) {
        return false;
    }

    $reponseEsc = mysqli_real_escape_string($con, $reponse);
    $sql = "UPDATE avis SET reponse_vendeur = '$reponseEsc', dateReponse = NOW() WHERE idAvis = $idAvis";
    return mysqli_query($con, $sql);
}

// =========================================
// PERFORMANCES VENDEURS (ADMIN DASHBOARD)
// =========================================

// Filtre de période pour les requêtes de performance
function getPeriodeFiltre($periode) {
    switch ($periode) {
        case 'today':
            return "AND DATE(c.dateCommande) = CURDATE()";
        case 'week':
            return "AND c.dateCommande >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
        case 'month':
            return "AND c.dateCommande >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
        case 'year':
            return "AND c.dateCommande >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
        case 'all':
        default:
            return "";
    }
}

// Commandes par produit (quantités vendues, commandes validées uniquement)
// Retourne: idProduit, libelle, quantite_vendue, nb_commandes
function getCommandesParProduit($con, $periode = 'all') {
    $filtrePeriode = getPeriodeFiltre($periode);
    
    $sql = "SELECT 
                p.idProduit,
                p.libelle,
                COALESCE(SUM(dc.quantite), 0) AS quantite_vendue,
                COUNT(DISTINCT c.idCommande) AS nb_commandes
            FROM produit p
            INNER JOIN detailCommande dc ON dc.idProduit = p.idProduit
            INNER JOIN commande c ON c.idCommande = dc.idCommande
            WHERE c.statut IN ('PAYEE', 'LIVREE') $filtrePeriode
            GROUP BY p.idProduit, p.libelle
            ORDER BY quantite_vendue DESC, nb_commandes DESC";
    
    $res = mysqli_query($con, $sql);
    $produits = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['quantite_vendue'] = (int) $row['quantite_vendue'];
            $row['nb_commandes'] = (int) $row['nb_commandes'];
            $produits[] = $row;
        }
    }
    return $produits;
}

// Performances globales des vendeurs (pour le tableau admin)
// Retourne un tableau de vendeurs avec leurs stats agrégées
function getPerformancesVendeurs($con, $periode = 'all') {
    $filtrePeriode = getPeriodeFiltre($periode);
    $idRoleVendeur = (int) getRoleIdByLibelle('vendeur');

    // Utiliser une CTE pour calculer les stats par vendeur sans doublons
    $sql = "WITH vendeur_stats AS (
                SELECT 
                    u.idUtilisateur,
                    u.nom,
                    u.boutiqueNom,
                    COALESCE(SUM(dc.quantite), 0) AS produits_vendus,
                    COALESCE(SUM(dc.quantite * dc.prixUnitaire), 0) AS chiffre_affaires,
                    COUNT(DISTINCT c.idCommande) AS nb_commandes
                FROM utilisateur u
                INNER JOIN produit p ON p.idVendeur = u.idUtilisateur
                INNER JOIN detailCommande dc ON dc.idProduit = p.idProduit
                INNER JOIN commande c ON c.idCommande = dc.idCommande
                WHERE u.idRole = $idRoleVendeur
                  AND c.statut IN ('PAYEE', 'LIVREE') $filtrePeriode
                GROUP BY u.idUtilisateur, u.nom, u.boutiqueNom
            ),
            produit_notes AS (
                SELECT p.idVendeur, AVG(a.note) AS note_moyenne
                FROM avis a
                INNER JOIN produit p ON p.idProduit = a.idProduit
                WHERE p.idVendeur IS NOT NULL
                GROUP BY p.idVendeur
            )
            SELECT 
                vs.idUtilisateur,
                vs.nom,
                vs.boutiqueNom,
                vs.produits_vendus,
                vs.chiffre_affaires,
                vs.nb_commandes,
                COALESCE(pn.note_moyenne, 0) AS note_moyenne
            FROM vendeur_stats vs
            LEFT JOIN produit_notes pn ON pn.idVendeur = vs.idUtilisateur
            ORDER BY vs.produits_vendus DESC, vs.chiffre_affaires DESC";

    $res = mysqli_query($con, $sql);
    $vendeurs = [];
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $row['chiffre_affaires'] = (float) $row['chiffre_affaires'];
            $row['produits_vendus'] = (int) $row['produits_vendus'];
            $row['nb_commandes'] = (int) $row['nb_commandes'];
            $row['note_moyenne'] = round((float) $row['note_moyenne'], 2);
            // Commission 10% pour ZA CHÈTE, net vendeur = 90%
            $row['commission_10'] = round($row['chiffre_affaires'] * 0.10, 2);
            $row['ca_net_vendeur'] = round($row['chiffre_affaires'] * 0.90, 2);
            $vendeurs[] = $row;
        }
    }
    return $vendeurs;
}

// Données pour graphique Chart.js (admin dashboard)
// Retourne labels + datasets prêts pour Chart.js
function getPerformancesVendeursChartData($con, $periode = 'all') {
    $vendeurs = getPerformancesVendeurs($con, $periode);
    $labels = [];
    $dataProduits = [];
    $dataCA = [];
    $dataNotes = [];
    $couleurs = [];
    $palette = [
        '#e74c3c', '#3498db', '#2ecc71', '#f39c12', '#9b59b6',
        '#1abc9c', '#e67e22', '#e84393', '#00cec9', '#6c5ce7',
        '#fd79a8', '#a29bfe', '#ffeaa7', '#fab1a0', '#81ecec'
    ];
    foreach ($vendeurs as $i => $v) {
        $labels[] = $v['boutiqueNom'] ?: $v['nom'];
        $dataProduits[] = (int) $v['produits_vendus'];
        $dataCA[] = round((float) $v['chiffre_affaires'], 2);
        $dataNotes[] = (float) $v['note_moyenne'];
        $couleurs[] = $palette[$i % count($palette)];
    }
    return [
        'labels' => $labels,
        'produits_vendus' => $dataProduits,
        'chiffre_affaires' => $dataCA,
        'notes_moyennes' => $dataNotes,
        'couleurs' => $couleurs,
    ];
}

// =========================================
// UPLOAD D'IMAGES (produits, boutiques, profils)
// =========================================
// Retourne le chemin relatif (ex : uploads/produits/xxx.jpg), false si type
// non autorisé, null si aucun fichier fourni.
function uploaderImage($fichier, $dossierRelatif, $prefixe = 'image') {
    if (empty($fichier['name']) || !empty($fichier['error'])) {
        return null;
    }
    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!in_array($ext, $allowed)) {
        return false;
    }
    $racine = dirname(__DIR__); // dossier racine du projet
    $dossierAbsolu = $racine . '/' . trim($dossierRelatif, '/');
    if (!is_dir($dossierAbsolu)) {
        mkdir($dossierAbsolu, 0777, true);
    }
    $nomFichier = $prefixe . '_' . time() . '_' . mt_rand(100, 999) . '.' . $ext;
    if (!move_uploaded_file($fichier['tmp_name'], $dossierAbsolu . '/' . $nomFichier)) {
        return false;
    }
    return trim($dossierRelatif, '/') . '/' . $nomFichier;
}

?>