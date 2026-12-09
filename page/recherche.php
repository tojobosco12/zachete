<?php
session_start();
include("../inc/connexion.php");
include("../inc/product_card.php");
$con = connect();

// Récupération sécurisée du mot-clé
$q = isset($_GET['q']) ? mysqli_real_escape_string($con, $_GET['q']) : '';

// Requête SQL pour chercher dans le libellé ou la description
$sql = "SELECT * FROM produit WHERE libelle LIKE '%$q%' OR description LIKE '%$q%'";
$resultats = mysqli_query($con, $sql);

$cart_count = getCartCountForCurrentUser($con);

$projectPath = '/' . basename(dirname(dirname(__FILE__)));
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats de recherche | Zachète</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=8">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
    <link rel="icon" type="image/png" size="32*32" href="favicon.png">
    <style>
        .no-result { text-align: center; font-size: 18px; color: #666; margin-top: 50px; }
    </style>
</head>
<body>

    <?php include('../inc/header_nav.php'); ?>

    <section class="products">
        <h2 class="section-title">Résultats pour "<?php echo htmlspecialchars($q); ?>"</h2>

        <div class="product-grid">
            <?php
            if(mysqli_num_rows($resultats) > 0){
                while($produit = mysqli_fetch_assoc($resultats)){
                    renderProductCard($produit, $con, $projectPath);
                }
            } else {
                echo "<div class='no-result'>Désolé, aucun produit ne correspond à votre recherche.</div>";
            }
            ?>
        </div>
    </section>

    <script>window.CART_LOGGED_IN = <?php echo isset($_SESSION["id_utilisateur"]) ? 'true' : 'false'; ?>;</script>
    <script src="<?php echo url('inc/toast.js'); ?>"></script>
    <script src="<?php echo url('inc/cart_ajax.js'); ?>"></script>

    <?php include('../inc/cart_widget.php'); ?>

</body>
</html>