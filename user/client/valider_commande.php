<?php
session_start();
include("../../inc/fonction.php");
$con = connect();

// Sécurité : Vérifier que l'utilisateur est connecté
if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: ../page/login.php");
    exit();
}

$idUser = $_SESSION['id_utilisateur'];

// 1. Récupérer les articles du panier de l'utilisateur pour calculer le montant total global
$sqlPanier = "SELECT pa.idProduit, p.prix, pa.quantite, p.stock, p.libelle
              FROM panier pa
              JOIN produit p ON pa.idProduit = p.idProduit
              WHERE pa.idUtilisateur = $idUser";
$resPanier = mysqli_query($con, $sqlPanier);

if (mysqli_num_rows($resPanier) == 0) {
    die("Votre panier est vide, impossible de générer une commande.");
}

// Commencer une transaction pour sécuriser l'écriture simultanée dans plusieurs tables
mysqli_begin_transaction($con);
try {
    $total_general = 0;
    $articles_commande = [];

    // Vérification des stocks avant toute modification
    while ($row = mysqli_fetch_assoc($resPanier)) {
        if ($row['quantite'] > $row['stock']) {
            set_flash_and_redirect(
                "Stock insuffisant pour l'article : " . $row['libelle'] . " (Disponible : " . $row['stock'] . ")",
                './panier_vue.php'
            );
        }

        $total_general += $row['prix'] * $row['quantite'];
        $articles_commande[] = $row;
    }

    // 2. Créer l'enregistrement dans la table `commande`
    // Statut par défaut : 'EN_ATTENTE' d'après ta structure
    $sqlCommande = "INSERT INTO commande (total, idUtilisateur, statut) VALUES ($total_general, $idUser, 'EN_ATTENTE')";
    if (!mysqli_query($con, $sqlCommande)) {
        set_flash_and_redirect("Erreur lors de la création de la commande globale.", './panier_vue.php');
    }

    // Récupérer l'ID de la commande tout juste générée
    $idCommande = mysqli_insert_id($con);

    // 3. Boucler sur chaque article pour remplir `detailCommande`, vider le stock, et créer le mouvement de stock
    foreach ($articles_commande as $article) {
        $idProd = $article['idProduit'];
        $qty = $article['quantite'];
        $prixUnit = $article['prix'];

        // A. Insertion dans detailCommande
        $sqlDetail = "INSERT INTO detailCommande (quantite, prixUnitaire, idProduit, idCommande)
                      VALUES ($qty, $prixUnit, $idProd, $idCommande)";
        if (!mysqli_query($con, $sqlDetail)) {
            set_flash_and_redirect("Erreur lors de l'enregistrement des détails de la commande.", './panier_vue.php');
        }

        // B. Mettre à jour (diminuer) le stock dans la table `produit`
        $sqlUpStock = "UPDATE produit SET stock = stock - $qty WHERE idProduit = $idProd";

        if (!mysqli_query($con, $sqlUpStock)) {
            set_flash_and_redirect("Erreur lors de la mise à jour des stocks produits.", './panier_vue.php');
        }

        // C. Ajouter un historique dans `mouvementStock` (Type: 'SORTIE')
        $sqlMvmt = "INSERT INTO mouvementStock (quantite, typeMouvement, idProduit)
                    VALUES ($qty, 'SORTIE', $idProd)";

        if (!mysqli_query($con, $sqlMvmt)) {
            set_flash_and_redirect("Erreur lors de la journalisation du mouvement de stock.", './panier_vue.php');
        }
    }

    // 4. Tout est bon : on vide le panier de l'utilisateur dans la base de données
    mysqli_query($con, "DELETE FROM panier WHERE idUtilisateur = $idUser");

    // Valider définitivement la transaction en base de données
    mysqli_commit($con);

    // Confirmation par flash affichée en toast sur la page d'accueil
    $_SESSION['flash'] = "Commande validée avec succès ! ID Commande : #" . $idCommande;
    header("Location: ../../acceuil/");
    exit();

} catch (Exception $e) {
    // En cas d'erreur (ex: stock épuisé au dernier moment), on annule tout ce qui a été fait
    mysqli_rollback($con);

    set_flash_and_redirect("Échec de la validation : " . $e->getMessage(), './panier_vue.php');
}

?>