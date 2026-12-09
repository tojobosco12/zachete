<?php
session_start();

// 1. On inclut ton fichier de connexion
include("../../inc/connexion.php");
include("../../inc/fonction.php");

// 2. On récupère la connexion en appelant ta fonction connect()
$con = connect();

if (!isset($_SESSION['id_utilisateur'])) {
    header("Location: ../page/login.php");
    exit();
}

$idUser = $_SESSION['id_utilisateur'];

// --- GESTION DES ACTIONS ---
if (isset($_GET['action']) && isset($_GET['id'])) {
    $idProd = intval($_GET['id']);

    if ($_GET['action'] == 'plus') {
        mysqli_query($con, "UPDATE panier pa
                            JOIN produit p ON p.idProduit = pa.idProduit
                            SET pa.quantite = pa.quantite + 1
                            WHERE pa.idProduit = $idProd AND pa.idUtilisateur = $idUser AND pa.quantite < p.stock");
    }
    elseif ($_GET['action'] == 'moins') {
        mysqli_query($con, "UPDATE panier SET quantite = quantite - 1 WHERE idProduit = $idProd AND idUtilisateur = $idUser AND quantite > 1");
    }
    elseif ($_GET['action'] == 'supprimer') {
        mysqli_query($con, "DELETE FROM panier WHERE idProduit = $idProd AND idUtilisateur = $idUser");
    }
    header("Location: panier_vue.php");
    exit();
}

// Vider tout le panier
if (isset($_GET['action']) && $_GET['action'] == 'vider_tout') {
    // Vider tous les articles du panier dans la base de données
    mysqli_query($con, "DELETE FROM panier WHERE idUtilisateur = $idUser");
    header("Location: panier_vue.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon Panier | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <style>
        body { font-family: 'Segoe UI', sans-serif; margin: 0; padding: 0; background: #f4f4f4; }
        .panier-container { max-width: 900px; margin: 30px auto; background: white; padding: 25px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.08); }
        .panier-container h2 { color: #2f3542; margin-top: 0; display: flex; align-items: center; gap: 10px; }
        .panier-container h2 i { color: #ff4757; }
        .table-responsive { width: 100%; overflow-x: auto; margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; min-width: 680px; }
        th { background: #2f3542; color: white; padding: 13px 15px; text-align: left; font-size: 14px; white-space: nowrap; }
        th.num, td.num { text-align: right; }
        td { padding: 15px; border-bottom: 1px solid #eee; vertical-align: middle; }
        tbody tr:nth-child(even) { background: #fafafa; }
        tbody tr:hover { background: #f4f6f8; }
        .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
        .product-name { font-weight: 600; color: #2f3542; }
        .product-stock { color: #7f8c8d; display: block; font-size: 12px; margin-top: 2px; }
        .btn-qty { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; text-decoration: none; background: #eee; color: #333; border-radius: 50%; font-weight: bold; transition: 0.2s; }
        .btn-qty:hover { background: #ff4757; color: white; }
        .btn-qty.disabled { opacity: 0.4; cursor: not-allowed; }
        .btn-qty.disabled:hover { background: #eee; color: #333; }
        .qty-value { margin: 0 10px; font-weight: bold; min-width: 20px; text-align: center; display: inline-block; }
        .btn-remove { color: #e74c3c; text-decoration: none; font-size: 16px; transition: 0.2s; }
        .btn-remove:hover { color: #c0392b; }
        .total { font-size: 22px; font-weight: bold; text-align: right; margin-top: 20px; color: #ff4757; padding-top: 15px; border-top: 2px solid #f0f0f0; }
        .cart-actions { display: flex; justify-content: center; gap: 12px; margin-top: 25px; flex-wrap: wrap; }
        .btn-valider { padding: 12px 24px; background: #27ae60; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-valider:hover { background: #219653; }
        .btn-vider { padding: 12px 24px; background: #ff4757; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; transition: 0.3s; }
        .btn-vider:hover { background: #e63946; }
        .cart-empty { text-align: center; padding: 30px 10px; color: #7f8c8d; }
        .cart-empty a { color: #ff4757; font-weight: bold; }

        @media(max-width: 480px){
            .panier-container { margin: 20px; padding: 20px; }
            th, td { padding: 10px; font-size: 13px; }
            .btn-valider, .btn-vider { width: 100%; justify-content: center; }
        }
    </style>
</head>
<body>

<?php $cart_count = getCartCountForCurrentUser($con); include('../../inc/header_nav.php'); ?>

<div class="panier-container">
    <h2><i class="fas fa-shopping-cart"></i> Votre Panier</h2>
    <div style="display: flex; justify-content: flex-end; margin-bottom: 20px; align-items: center;">
        <a href="<?php echo url('page/produit.php'); ?>" style="text-decoration: none; color: red; font-weight: bold; font-size: 15px; border: 1px solid red; padding: 5px 15px; border-radius: 20px; transition: 0.3s;">
         Voir les produits <i class="fas fa-shopping-bag"></i>
        </a>
    </div>

    <?php
    // Utilisation de la variable $con récupérée via connect()
    $sql = "SELECT pa.idProduit, p.libelle, p.prix, p.urlPhoto, p.stock, pa.quantite
            FROM panier pa
            JOIN produit p ON pa.idProduit = p.idProduit
            WHERE pa.idUtilisateur = $idUser";

    $res = mysqli_query($con, $sql);

    if (!$res) {
        die("Erreur SQL : " . mysqli_error($con));
    }

    if (mysqli_num_rows($res) == 0) {
        echo "<p class='cart-empty'>Votre panier est vide. <a href='../../acceuil/'>Continuer mes achats</a></p>";
    } else {
        echo "<div class='table-responsive'><table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Produit</th>
                        <th class='num'>Prix Unit.</th>
                        <th>Quantité</th>
                        <th class='num'>Sous-total</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>";

        $total_general = 0;
        while ($row = mysqli_fetch_assoc($res)) {
            $id = $row['idProduit'];
            $sous_total = $row['prix'] * $row['quantite'];
            $total_general += $sous_total;

            echo "<tr>
                    <td>" . (!empty($row['urlPhoto']) ? "<img src='../../" . htmlspecialchars($row['urlPhoto']) . "' alt='" . htmlspecialchars($row['libelle']) . "' class='product-img'>" : "") . "</td>
                    <td><span class='product-name'>" . htmlspecialchars($row['libelle']) . "</span>
                        <small class='product-stock'>Stock disponible : " . $row['stock'] . "</small>
                    </td>
                    <td class='num'>" . number_format($row['prix'], 0, '.', ' ') . " Ar</td>
                    <td>
                        <a href='?action=moins&id=$id' class='btn-qty'>-</a>
                        <span class='qty-value'>" . $row['quantite'] . "</span>
                        " . ($row['quantite'] >= $row['stock'] ? "<a href='#' class='btn-qty disabled' onclick=\"return false;\" title='Stock maximum atteint'>+</a>" : "<a href='?action=plus&id=$id' class='btn-qty'>+</a>") . "
                    </td>
                    <td class='num'>" . number_format($sous_total, 0, '.', ' ') . " Ar</td>
                    <td><a href='?action=supprimer&id=$id' class='btn-remove' title='Supprimer'><i class='fas fa-trash'></i></a></td>
                  </tr>";
        }
        echo "</tbody></table></div>";
        echo "<div class='total'>Total : " . number_format($total_general, 0, '.', ' ') . " Ar</div>";

        if (isset($_SESSION['flash'])) {
            afficherFlash();
        }

        echo "<div class='cart-actions'>
                <a href='paiement.php' class='btn-valider'>
                    <i class='fas fa-credit-card'></i> Valider la commande
                </a>
                <a href='?action=vider_tout' class='btn-vider' onclick=\"return confirm('Êtes-vous sûr de vouloir vider votre panier ?');\">
                    <i class='fas fa-trash'></i> Vider le panier
                </a>
              </div>";
    }
    ?>
</div>

    <script src="../../inc/toast.js"></script>
</body>
</html>