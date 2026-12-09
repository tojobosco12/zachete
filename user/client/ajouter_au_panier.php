<?php
session_start();
header('Content-Type: application/json');

include("../../inc/connexion.php");

$con = connect();

$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';

if (isset($_GET['id']) && isset($_SESSION['id_utilisateur'])) {
    $idProd = intval($_GET['id']);
    $idUser = $_SESSION['id_utilisateur'];
    $qty = isset($_GET['quantite']) ? max(1, intval($_GET['quantite'])) : 1;

    // Récupérer le stock du produit
    $prod = mysqli_query($con, "SELECT stock FROM produit WHERE idProduit = $idProd");
    $prodRow = mysqli_fetch_assoc($prod);

    if (!$prodRow) {
        echo json_encode(['success' => false, 'message' => 'Produit introuvable.']);
        exit();
    }
    $stock = (int) $prodRow['stock'];

    // Quantité actuelle de ce produit dans le panier
    $check = mysqli_query($con, "SELECT quantite FROM panier WHERE idUtilisateur = $idUser AND idProduit = $idProd");
    $currentQty = 0;
    if ($row = mysqli_fetch_assoc($check)) {
        $currentQty = (int) $row['quantite'];
    }

    // Vérification du stock : on ne peut pas dépasser le stock disponible
    if ($currentQty + $qty > $stock) {
        echo json_encode(['success' => false, 'message' => 'Stock maximum atteint (' . $stock . ').']);
        exit();
    }

    if ($currentQty > 0) {
        mysqli_query($con, "UPDATE panier SET quantite = quantite + $qty WHERE idUtilisateur = $idUser AND idProduit = $idProd");
    } else {
        mysqli_query($con, "INSERT INTO panier (idUtilisateur, idProduit, quantite) VALUES ($idUser, $idProd, $qty)");
    }

    // Récupérer le nouveau nombre total d'articles
    $result = mysqli_query($con, "SELECT SUM(quantite) as total FROM panier WHERE idUtilisateur = $idUser");
    $row = mysqli_fetch_assoc($result);
    $cart_count = $row['total'] ?? 0;

    echo json_encode(['success' => true, 'cart_count' => $cart_count]);
    exit();
}

if ($is_ajax) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}
header("Location: ../../page/login.php");
exit();