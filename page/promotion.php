<?php
session_start();
include("../inc/fonction.php");
include("../inc/connexion.php");
include("../inc/product_card.php");
$con = connect();

$reduction = 25;
$sqlPromo = "SELECT * FROM produit ORDER BY dateCreation DESC LIMIT 8";
$resultPromo = mysqli_query($con, $sqlPromo);
$produitsPromo = [];
if ($resultPromo) {
    while ($row = mysqli_fetch_assoc($resultPromo)) {
        $produitsPromo[] = $row;
    }
}

$cart_count = getCartCountForCurrentUser($con);
$projectPath = '/' . basename(dirname(dirname(__FILE__)));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zachète | Promotions</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo url('css/shop.css'); ?>?v=8">
    <link rel="stylesheet" href="<?php echo url('css/toast.css'); ?>">
</head>
<body>

    <?php include('../inc/header_nav.php'); ?>

    <header class="promo-banner">
        <h1><i class="fas fa-percentage"></i> Offres de Folie</h1>
        <p>Jusqu'à -<?php echo (int) $reduction; ?>% sur une sélection d'articles. Profitez-en avant épuisement des stocks !</p>
    </header>

    <section class="products">
        <h2 class="section-title">Nos Promotions</h2>

        <div class="product-grid">
            <?php foreach ($produitsPromo as $produit): ?>
                <?php
                $nouveauPrix = (float) $produit['prix'];
                $ancienPrix = $reduction > 0 ? round($nouveauPrix / (1 - $reduction / 100)) : $nouveauPrix;
                ?>
                <div class="product-card promo-card">
                    <div class="discount-badge">-<?php echo (int) $reduction; ?>%</div>
                    <img src="<?php echo htmlspecialchars($projectPath) . '/' . htmlspecialchars($produit['urlPhoto']); ?>" alt="<?php echo htmlspecialchars($produit['libelle']); ?>">
                    <h3><?php echo htmlspecialchars($produit['libelle']); ?></h3>
                    <p class="price">
                        <span class="old-price"><?php echo number_format($ancienPrix, 0, ',', ' '); ?> Ar</span>
                        <span class="new-price"><?php echo number_format($nouveauPrix, 0, ',', ' '); ?> Ar</span>
                    </p>
                    <p class="stock">Stock: <?php echo (int) $produit['stock']; ?></p>
                    <a href="<?php echo url('user/client/ajouter_au_panier.php?id=' . (int) $produit['idProduit']); ?>">
                        <button type="button" class="add-to-cart">J'en profite</button>
                    </a>
                </div>
            <?php endforeach; ?>

            <?php if (empty($produitsPromo)): ?>
                <p class="no-result">Aucune promotion disponible pour le moment.</p>
            <?php endif; ?>
        </div>
    </section>

    <script src="<?php echo url('inc/toast.js'); ?>"></script>
    <script src="<?php echo url('inc/cart_ajax.js'); ?>"></script>

    <?php include('../inc/cart_widget.php'); ?>

</body>
</html>